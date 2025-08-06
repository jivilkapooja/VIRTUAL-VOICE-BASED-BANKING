import sys
import json
import numpy as np
import face_recognition
from scipy.spatial.distance import euclidean
import base64
import cv2

def compare_faces(stored_image_bytes, new_descriptor):
    # Convert image bytes to OpenCV image
    np_arr = np.frombuffer(stored_image_bytes, np.uint8)
    img = cv2.imdecode(np_arr, cv2.IMREAD_COLOR)

    # Get descriptor
    stored_face_encodings = face_recognition.face_encodings(img)
    if not stored_face_encodings:
        return False

    stored_descriptor = stored_face_encodings[0]

    # Compare
    distance = euclidean(stored_descriptor, new_descriptor)
    return distance < 0.6

if __name__ == "__main__":
    # Read JSON input from PHP
    input_data = json.load(sys.stdin)
    image_b64 = input_data["stored_image_b64"]
    new_descriptor = input_data["new_descriptor"]

    stored_bytes = base64.b64decode(image_b64)
    match = compare_faces(stored_bytes, new_descriptor)

    print(json.dumps({"match": match}))
