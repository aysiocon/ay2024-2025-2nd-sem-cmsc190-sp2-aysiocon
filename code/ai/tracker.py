# ai/tracker.py

import cv2
import numpy as np
from datetime import datetime
from collections import deque
from scipy.optimize import linear_sum_assignment
from ultralytics import YOLO
import requests 

from dotenv import load_dotenv
import os
load_dotenv()

class ObjectTracker:
    def __init__(self, max_disappeared=30, max_distance=50):
        self.next_object_id = 0
        self.objects = {}  # Dictionary to store object info
        self.disappeared = {}  # Dictionary to store how long an object has been missing
        self.max_disappeared = max_disappeared
        self.max_distance = max_distance
        self.history = {}  # Dictionary to store object history
        self.results = {}  # Dictionary to store final results of disappeared objects
        self.plates = {}  # Store license plate info per object

    def register(self, box, make_cls, brand_cls, color, has_sticker, 
                make_conf, brand_conf, sticker_conf, plate_text):
        self.objects[self.next_object_id] = {
            'box': box,
            'make': make_cls,
            'brand': brand_cls,
            'color': color,
            'sticker': has_sticker,
            'make_conf': make_conf,
            'brand_conf': brand_conf,
            'sticker_conf': sticker_conf,
            'last_seen': datetime.now(),
            'best_make': make_cls,
            'best_brand': brand_cls,
            'best_sticker': has_sticker,
            'best_make_conf': make_conf,
            'best_brand_conf': brand_conf,
            'best_sticker_conf': sticker_conf,
            'plate': plate_text,
            'best_plate': plate_text
        }
        self.disappeared[self.next_object_id] = 0
        self.history[self.next_object_id] = deque(maxlen=30)  # Store last 30 positions
        self.history[self.next_object_id].append(box)
        self.plates[self.next_object_id] = plate_text
        self.next_object_id += 1

    def save_single_result(self, output_dir, obj_id, result):
        """Save a single object's result to the file"""
        results_file = os.path.join(output_dir, "vehicles_log.txt")
        with open(results_file, 'a') as f:
            result_str = (
                f"Class: {result.get('vehicle_class', '')}\n"
                f"Make/Model: {result.get('vehicle_make_model', '')}\n"
                f"Color: {result.get('vehicle_color', '')}\n"
                f"Sticker: {result.get('with_UP_sticker', '')}\n"
                f"Plate: {result.get('license_plate_number', 'No Plate')}\n"
                f"Last Seen: {result.get('timestamp', '')}\n"
                f"{'-' * 50}\n"
            )
            # Print to console
            print("\nSaving object:")
            print(result_str)
            # Write to file
            f.write(result_str)
        
        print(f"Object saved to: {results_file}")

    def update(self, boxes, make_cls_list, brand_cls_list, color_list, sticker_list, 
              make_conf_list, brand_conf_list, sticker_conf_list, plate_list):
        # If no objects are being tracked, register all new objects
        if len(self.objects) == 0:
            for i in range(len(boxes)):
                self.register(boxes[i], make_cls_list[i], brand_cls_list[i], 
                            color_list[i], sticker_list[i],
                            make_conf_list[i], brand_conf_list[i], sticker_conf_list[i], plate_list[i])
            return

        # Calculate centroids for existing objects
        existing_centroids = np.array([self._get_centroid(self.objects[obj_id]['box']) 
                                     for obj_id in self.objects.keys()])
        
        # Calculate centroids for new detections
        new_centroids = np.array([self._get_centroid(box) for box in boxes])

        # Calculate distances between existing and new centroids
        distances = np.zeros((len(existing_centroids), len(new_centroids)))
        for i in range(len(existing_centroids)):
            for j in range(len(new_centroids)):
                distances[i, j] = np.linalg.norm(existing_centroids[i] - new_centroids[j])

        # Find matches using Hungarian algorithm
        from scipy.optimize import linear_sum_assignment
        row_ind, col_ind = linear_sum_assignment(distances)

        # Update matched objects
        used_cols = set()
        for row, col in zip(row_ind, col_ind):
            if distances[row, col] > self.max_distance:
                continue

            obj_id = list(self.objects.keys())[row]
            self.objects[obj_id]['box'] = boxes[col]
            self.objects[obj_id]['make'] = make_cls_list[col]
            self.objects[obj_id]['brand'] = brand_cls_list[col]
            self.objects[obj_id]['color'] = color_list[col]
            self.objects[obj_id]['sticker'] = sticker_list[col]
            self.objects[obj_id]['make_conf'] = make_conf_list[col]
            self.objects[obj_id]['brand_conf'] = brand_conf_list[col]
            self.objects[obj_id]['sticker_conf'] = sticker_conf_list[col]
            self.objects[obj_id]['last_seen'] = datetime.now()
            self.objects[obj_id]['plate'] = plate_list[col]

            # Update best values if new confidences are higher
            if make_conf_list[col] > self.objects[obj_id]['best_make_conf']:
                self.objects[obj_id]['best_make'] = make_cls_list[col]
                self.objects[obj_id]['best_make_conf'] = make_conf_list[col]
            if brand_conf_list[col] > self.objects[obj_id]['best_brand_conf']:
                self.objects[obj_id]['best_brand'] = brand_cls_list[col]
                self.objects[obj_id]['best_brand_conf'] = brand_conf_list[col]
            if sticker_conf_list[col] > self.objects[obj_id]['best_sticker_conf']:
                self.objects[obj_id]['best_sticker'] = sticker_list[col]
                self.objects[obj_id]['best_sticker_conf'] = sticker_conf_list[col]
            if plate_list[col] != "No Plate":
                self.objects[obj_id]['best_plate'] = plate_list[col]

            self.disappeared[obj_id] = 0
            self.history[obj_id].append(boxes[col])
            self.plates[obj_id] = plate_list[col]
            used_cols.add(col)

        # Register new objects
        for i in range(len(boxes)):
            if i not in used_cols:
                self.register(boxes[i], make_cls_list[i], brand_cls_list[i], 
                            color_list[i], sticker_list[i],
                            make_conf_list[i], brand_conf_list[i], sticker_conf_list[i], plate_list[i])

        # Update disappeared objects
        for obj_id in list(self.disappeared.keys()):
            self.disappeared[obj_id] += 1
            if self.disappeared[obj_id] > self.max_disappeared:
                # Save the object's final state to results before removing
                print(f"\nObject {obj_id} disappeared. Saving final state...")

                import json

                result = {
                    'license_plate_number': self.objects[obj_id]['best_plate'], #takes the total from existing record + "No Plate" if "No Plate"
                    'vehicle_class': self.objects[obj_id]['best_make'],
                    'vehicle_make_model': self.objects[obj_id]['best_brand'],
                    'vehicle_color': self.objects[obj_id]['color'],
                    'with_UP_sticker': self.objects[obj_id]['best_sticker'],
                    'timestamp': self.objects[obj_id]['last_seen']
                }

                result['timestamp'] = result['timestamp'].isoformat() if hasattr(result['timestamp'], 'isoformat') else str(result['timestamp'])
                
                # Send to NEON
                neon_url = "https://api.sp.maylaban.online/api/vehicle_movements"
                headers = {
                    "X-API-KEY": os.getenv("NEON_API_KEY"),
                    "Content-Type": "application/json"
                }
                try:
                    response = requests.post(neon_url, json=result, headers=headers, timeout=5)
                    print(f"Sent to NEON, status: {response.status_code}, response: {response.text}")
                except Exception as e:
                    print(f"Failed to send to NEON: {e}")  
 
                # Save object to file
                self.save_single_result("./output", obj_id, result)
                # Also store in results dictionary
                self.results[obj_id] = result
                del self.objects[obj_id]
                del self.disappeared[obj_id]
                del self.history[obj_id]
                del self.plates[obj_id]

    def _get_centroid(self, box):
        x1, y1, x2, y2 = box
        return np.array([(x1 + x2) / 2, (y1 + y2) / 2])

    def save_results(self, output_dir, append=False):
        results_file = os.path.join(output_dir, "results.txt")
        mode = 'a' if append else 'w'
        
        with open(results_file, mode) as f:
            if not append:
                f.write("=== Detection Results ===\n\n")
            
            for obj_id, result in self.results.items():
                result_str = (
                    f"Object ID: {obj_id}\n"
                    f"Make: {result['make']}\n"
                    f"Brand: {result['brand']}\n"
                    f"Color: {result['color']}\n"
                    f"Sticker: {result['sticker']}\n"
                    f"Plate: {result.get('plate', 'No Plate')}\n"
                    f"Last Seen: {result['last_seen']}\n"
                    f"{'-' * 50}\n"
                )
                # Print to console
                print("\nSaving object:")
                print(result_str)
                # Write to file
                f.write(result_str)


                # send to NEON

        
        print(f"\nResults saved to: {results_file}")
