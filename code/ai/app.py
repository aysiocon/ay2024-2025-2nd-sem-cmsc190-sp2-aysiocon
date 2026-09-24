# ai/app.py

from flask import Flask, request, jsonify
from flask_cors import CORS
from flask_socketio import SocketIO
import cv2, threading, time, os
from datetime import datetime
import numpy as np
from ultralytics import YOLO
import easyocr


from tracker import ObjectTracker  # Import ObjectTracker from tracker.py
from utils import get_dominant_color  # Add is_in_roi to imports

# === Load YOLOv8 Models ===
make_model = YOLO("./models/make - 736/best - make.pt")
brand_model = YOLO("./models/brand/best - brand.pt")
sticker_model = YOLO("./models/sticker - 736/best - sticker.pt")
lpr_model = YOLO("./models/LPR/best - LPR.pt")
# EasyOCR model
ocr_reader = easyocr.Reader(['en'], gpu=True)  # Set gpu=True if using a GPU




# === Flask Setup ===
app = Flask(__name__)
CORS(app)
socketio = SocketIO(app, cors_allowed_origins="*", async_mode='threading')

# === Globals ===
frame_lock = threading.Lock()
output_frame = None
recording = False
show_labels = True
roi_active = False  # Track if ROI is active
show_roi = True  # Controls whether ROI box is shown

# === Vehicle Tracking & Logging ===
tracker = ObjectTracker()  # Use the ObjectTracker from tracker.py
os.makedirs("output", exist_ok=True)
log_file_path = "output/vehicles_log.txt"

# === Flask Routes ===
@app.route("/run", methods=["POST"])
def run_yolo():
    global recording, tracker
    mode = request.form.get("mode")
    tracker = ObjectTracker()  # Reset tracker

    if mode == "0":
        source = 0  # Webcam
    elif mode == "1":
        file = request.files.get("video")
        if not file:
            return jsonify({"error": "No video uploaded"}), 400
        os.makedirs("uploads", exist_ok=True)
        path = f"uploads/{file.filename}"
        file.save(path)
        source = path
    else:
        return jsonify({"error": "Invalid mode"}), 400

    recording = True
    threading.Thread(target=run_detection, args=(source,), daemon=True).start()
    return jsonify({"message": "YOLO started"}), 200

@app.route("/stop", methods=["POST"])
def stop_yolo():
    global recording
    recording = False
    print("Stopping detection...")
    return jsonify({"message": "Detection stopped"}), 200

@socketio.on("toggle_labels")
def handle_toggle_labels(value):
    global show_labels
    show_labels = bool(value)
    print(f"Show labels set to: {show_labels}")

@socketio.on("toggle_roi")
def handle_toggle_roi(value):
    global show_roi
    show_roi = bool(value)
    print(f"Show ROI set to: {show_roi}")

# === Detection Thread ===
def draw_roi_box(frame):
    frame_height, frame_width = frame.shape[:2]
    roi_x1 = int(frame_width * 1/9)
    roi_x2 = int(frame_width * 11/12)
    roi_y1 = int(frame_height * 1/6)
    roi_y2 = int(frame_height)
    cv2.rectangle(frame, (roi_x1, roi_y1), (roi_x2, roi_y2), (255, 0, 0), 2)  # Blue box
    return frame

def is_in_roi(box, frame_width, frame_height):
    roi_x1 = int(frame_width * 1/9)
    roi_x2 = int(frame_width * 11/12)
    roi_y1 = int(frame_height * 1/6)
    roi_y2 = int(frame_height )

    x1, y1, x2, y2 = map(int, box)
    
    # Check if the bounding box is completely inside the ROI
    if x1 >= roi_x1 and x2 <= roi_x2 and y1 >= roi_y1 and y2 <= roi_y2:
        return True
    return False


def run_detection(source):
    global recording, show_labels, output_frame, tracker, show_roi

    cap = cv2.VideoCapture(source)
    if not cap.isOpened():
        print("Failed to open video source.")
        recording = False
        return

    output_dir = "./output"
    os.makedirs(output_dir, exist_ok=True)
    frame_count = 0
    frame_skip_rate = 3  # Adjust as needed

    last_tracked_objects = {}

    with open(os.path.join(output_dir, "results.txt"), 'w') as f:
        f.write("=== New Detection Session ===\n")
        f.write(f"Started at: {datetime.now()}\n")
        f.write("-" * 50 + "\n\n")

    while recording and cap.isOpened():
        ret, frame = cap.read()
        if not ret:
            break

        frame_count += 1
        frame_height, frame_width = frame.shape[:2]

        if show_roi:
            draw_roi_box(frame)

        # === Only run detection every N frames ===
        if frame_count % frame_skip_rate == 0:
            make_results = make_model.predict(frame, conf=0.7, verbose=False)[0]
            boxes = make_results.boxes

            if boxes is not None and boxes.xyxy is not None:
                current_boxes = []
                current_makes = []
                current_brands = []
                current_colors = []
                current_stickers = []
                current_make_confs = []
                current_brand_confs = []
                current_sticker_confs = []
                current_plates = []

                for i, box in enumerate(boxes.xyxy.cpu().numpy()):
                    if not is_in_roi(box, frame_width, frame_height):
                        continue

                    x1, y1, x2, y2 = map(int, box)
                    cropped = frame[y1:y2, x1:x2]
                    color = get_dominant_color(cropped)
                    make_cls = make_results.names[int(boxes.cls[i])]
                    make_conf = float(boxes.conf[i])

                    # === Brand Detection ===
                    if cropped.size > 0:
                        brand_results = brand_model.predict(cropped, conf=0.7, verbose=False)[0]
                        if brand_results.boxes:
                            brand_cls = brand_results.names[int(brand_results.boxes.cls[0])]
                            brand_conf = float(brand_results.boxes.conf[0])
                        else:
                            brand_cls, brand_conf = "No Brand", 0.0

                        # === Sticker Detection ===
                        sticker_results = sticker_model.predict(cropped, conf=0.7, verbose=False)[0]
                        has_sticker = False
                        sticker_conf = 0.0
                        if sticker_results.boxes and len(sticker_results.boxes.cls) > 0:
                            has_sticker = True
                            sticker_conf = float(sticker_results.boxes.conf[0])

                        # === LPR + OCR ===
                        try:
                            lpr_results = lpr_model.predict(cropped, conf=0.7, verbose=False)[0]
                            plate_text = "No Plate"
                            if lpr_results.boxes and lpr_results.names:
                                plate_box = lpr_results.boxes.xyxy[0].cpu().numpy().astype(int)
                                px1, py1, px2, py2 = plate_box
                                plate_crop = cropped[py1:py2, px1:px2]
                                if plate_crop.size > 0:
                                    plate_crop_rgb = cv2.cvtColor(plate_crop, cv2.COLOR_BGR2RGB)
                                    ocr_result = ocr_reader.readtext(plate_crop_rgb)
                                    if ocr_result:
                                        plate_text = max(ocr_result, key=lambda x: x[2])[1]
                        except:
                            plate_text = "No Plate"

                        current_plates.append(plate_text)
                    else:
                        brand_cls, brand_conf = "No Brand", 0.0
                        has_sticker = False
                        sticker_conf = 0.0
                        plate_text = "No Plate"
                        current_plates.append(plate_text)

                    current_boxes.append(box)
                    current_makes.append(make_cls)
                    current_brands.append(brand_cls)
                    current_colors.append(color)
                    current_stickers.append(has_sticker)
                    current_make_confs.append(make_conf)
                    current_brand_confs.append(brand_conf)
                    current_sticker_confs.append(sticker_conf)

                # === Update Tracker ===
                tracker.update(current_boxes, current_makes, current_brands,
                               current_colors, current_stickers,
                               current_make_confs, current_brand_confs,
                               current_sticker_confs, current_plates)

                last_tracked_objects = tracker.objects.copy()

        # === Draw from Tracker (always, even on skipped frames) ===
        if show_labels:
            for obj_id, obj_info in last_tracked_objects.items():
                box = obj_info['box']
                x1, y1, x2, y2 = map(int, box)
                label = f"{obj_info['make']}, {obj_info['brand']}, {obj_info['color']}, Sticker: {obj_info['sticker']}, Plate: {obj_info.get('plate', 'No Plate')}"

                label_size = cv2.getTextSize(label, cv2.FONT_HERSHEY_SIMPLEX, 0.5, 2)[0]
                label_width, label_height = label_size

                cv2.rectangle(frame, (x1, y1 - label_height - 10), (x1 + label_width, y1), (0, 255, 0), cv2.FILLED)
                cv2.putText(frame, label, (x1, y1 - 10),
                            cv2.FONT_HERSHEY_SIMPLEX, 0.5, (255, 255, 255), 2)
                cv2.rectangle(frame, (x1, y1), (x2, y2), (0, 255, 0), 2)

        # === Send frame to client ===
        with frame_lock:
            output_frame = frame.copy()

        try:
            success, buffer = cv2.imencode('.jpg', frame, [cv2.IMWRITE_JPEG_QUALITY, 40])
            if success:
                socketio.emit('video_frame', buffer.tobytes())
        except Exception as e:
            print(f"Error encoding/emitting frame: {str(e)}")

        time.sleep(0.001)

    # === Session End ===
    with open(os.path.join(output_dir, "results.txt"), 'a') as f:
        f.write(f"\nSession ended at: {datetime.now()}\n")
        f.write("=" * 50 + "\n")

    cap.release()
    print(f"Detection results saved to {os.path.join(output_dir, 'results.txt')}")


# === Run Server ===
if __name__ == "__main__":
    socketio.run(app, debug=True, port=5000)
