import mysql.connector
import face_recognition
import numpy as np
import io

# Connect to MySQL
conn = mysql.connector.connect(
    host="localhost",
    user="root",
    password="root",
    database="user_auth"
)
cursor = conn.cursor()

# Fetch accounts with image but no descriptor
cursor.execute("SELECT account_number, face_image FROM accounts WHERE face_descriptor IS NULL")

for account_number, face_blob in cursor.fetchall():
    print(f"Processing account: {account_number}")
    
    # Convert blob to image (bytes -> numpy array)
    image_data = io.BytesIO(face_blob).read()
    image_np = face_recognition.load_image_file(io.BytesIO(image_data))

    # Get face encodings
    encodings = face_recognition.face_encodings(image_np)
    if encodings:
        descriptor = encodings[0]
        descriptor_str = "[" + ",".join(map(str, descriptor)) + "]"
        
        # Update the database
        update_query = "UPDATE accounts SET face_descriptor = %s WHERE account_number = %s"
        cursor.execute(update_query, (descriptor_str, account_number))
        conn.commit()
        print(f"✅ Updated descriptor for account {account_number}")
    else:
        print(f"❌ No face found for account {account_number}")

cursor.close()
conn.close()
