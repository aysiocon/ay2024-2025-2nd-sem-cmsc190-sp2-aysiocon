# ai/utils.py

import numpy as np
from webcolors import hex_to_rgb, rgb_to_name
import cv2

CSS3_NAMES_TO_HEX = {
    "black": "#000000", "white": "#ffffff", "red": "#ff0000", "lime": "#00ff00",
    "blue": "#0000ff", "yellow": "#ffff00", "cyan": "#00ffff", "magenta": "#ff00ff",
    "silver": "#c0c0c0", "gray": "#808080", "maroon": "#800000", "olive": "#808000",
    "green": "#008000", "purple": "#800080", "teal": "#008080", "navy": "#000080"
}

def get_color_name(rgb_color):
    try:
        return rgb_to_name(rgb_color)
    except ValueError:
        # Fallback to closest match
        min_dist = float('inf')
        closest_name = None
        for name, hex_code in CSS3_NAMES_TO_HEX.items():
            r_c, g_c, b_c = hex_to_rgb(hex_code)
            dist = (r_c - rgb_color[0])**2 + (g_c - rgb_color[1])**2 + (b_c - rgb_color[2])**2
            if dist < min_dist:
                min_dist = dist
                closest_name = name
        return closest_name

def get_dominant_color(image):
    if image.size == 0:
        return "unknown"
    pixels = image.reshape(-1, 3)
    avg_color = np.mean(pixels, axis=0)
    r, g, b = int(avg_color[2]), int(avg_color[1]), int(avg_color[0])  # BGR to RGB
    return get_color_name((r, g, b))




