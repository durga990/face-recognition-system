"""Face attendance.

Usage:  python attendance.py <class> <section> <topic>

Opens the camera, recognises enrolled students of that class/section, saves
present/absent rows to MySQL and emails the absentees.
Settings (database, SMTP, match threshold) come from config.ini.
"""
import configparser
import os
import smtplib
import sys
from datetime import datetime
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText

import cv2

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
PHOTO_DIR = os.path.join(BASE_DIR, "uploads", "students")

FACE_SIZE = (100, 100)   # every face (stored + live) is reduced to this size before comparing
CONFIRM_FRAMES = 3       # a student must be matched in this many frames before counting as present
MATCH_MARGIN = 0.05      # best match must beat the runner-up by this much (avoids look-alike mix-ups)


def setup_output():
    """PHP reads our stdout as UTF-8; Windows pipes default to cp1252 and would crash on non-ASCII text."""
    for stream in (sys.stdout, sys.stderr):
        if hasattr(stream, "reconfigure"):
            stream.reconfigure(encoding="utf-8", errors="replace")


def load_config():
    cfg = configparser.ConfigParser()
    cfg.read(os.path.join(BASE_DIR, "config.ini"), encoding="utf-8")
    return cfg


# --------------------------------------------------------------------------- faces

def prepare_face(gray_crop):
    """Same preprocessing for stored and live faces so their scores are comparable."""
    face = cv2.resize(gray_crop, FACE_SIZE, interpolation=cv2.INTER_AREA)
    face = cv2.equalizeHist(face)            # reduces the effect of lighting differences
    return cv2.GaussianBlur(face, (3, 3), 0)


def detect_faces(cascade, gray, min_size):
    return cascade.detectMultiScale(gray, scaleFactor=1.1, minNeighbors=5, minSize=(min_size, min_size))


def load_reference(cascade, path):
    """Return the prepared FACE of an enrolled photo, or None if the file/face can't be used.

    The old code compared the live face against the WHOLE uploaded photo (background,
    shoulders and all), which almost never matched. We crop the face out first.
    """
    img = cv2.imread(path)
    if img is None:
        return None
    longest = max(img.shape[:2])
    if longest > 800:                         # phone photos are huge; Haar is slow and misses faces on them
        scale = 800.0 / longest
        img = cv2.resize(img, None, fx=scale, fy=scale, interpolation=cv2.INTER_AREA)
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    faces = detect_faces(cascade, gray, 40)
    if len(faces) == 0:
        return None
    x, y, w, h = max(faces, key=lambda f: f[2] * f[3])   # biggest face in the photo
    return prepare_face(gray[y:y + h, x:x + w])


def match_score(live, ref):
    """How well a live face matches an enrolled face, 0..1 (higher = more alike).

    Slides the centre of the live face over the enrolled face and keeps the best
    normalised correlation. Unlike a plain pixel-by-pixel comparison, this still
    works when the camera's face box moves a few pixels from frame to frame or the
    room light changes.
    """
    centre = live[10:90, 10:90]
    return float(cv2.matchTemplate(ref, centre, cv2.TM_CCOEFF_NORMED).max())


def best_match(face, references):
    """Compare one live face with every student; return (student_id, best_score, runner_up_score)."""
    best_id, best, second = None, 0.0, 0.0
    for sid, ref in references.items():
        score = match_score(face, ref)
        if score > best:
            best_id, second, best = sid, best, score
        elif score > second:
            second = score
    return best_id, best, second


# --------------------------------------------------------------------------- email

def send_absent_emails(cfg, absentees, topic):
    """absentees: list of (name, email). One SMTP login for everyone."""
    user = cfg.get("smtp", "user", fallback="").strip()
    password = cfg.get("smtp", "password", fallback="").replace(" ", "")
    if not user or not password:
        print("Emails skipped: set [smtp] user and password in config.ini to notify absent students.")
        return
    if not absentees:
        return

    host = cfg.get("smtp", "host", fallback="smtp.gmail.com")
    port = cfg.getint("smtp", "port", fallback=587)
    try:
        server = smtplib.SMTP(host, port, timeout=20)
        server.starttls()
        server.login(user, password)
    except Exception as exc:
        print(f"Could not log in to the email server, no emails were sent: {exc}")
        return

    sent = 0
    for name, email in absentees:
        if not email:
            continue
        msg = MIMEMultipart()
        msg["From"] = user
        msg["To"] = email
        msg["Subject"] = f"Attendance notification: {topic}"
        body = (f"Dear {name},\n\nYou were marked absent in today's class.\n"
                f"Topic: {topic}\n\nPlease take the necessary action.\n\nRegards,\nFaculty")
        msg.attach(MIMEText(body, "plain", "utf-8"))
        try:
            server.send_message(msg)
            sent += 1
        except Exception as exc:
            print(f"Failed to email {name} ({email}): {exc}")
    server.quit()
    print(f"Absence emails sent: {sent}/{len(absentees)}")


# --------------------------------------------------------------------------- main

def open_camera():
    cap = cv2.VideoCapture(0, cv2.CAP_DSHOW) if os.name == "nt" else cv2.VideoCapture(0)
    return cap if cap.isOpened() else None


def main():
    setup_output()
    if len(sys.argv) != 4:
        print("Usage: python attendance.py <class> <section> <topic>")
        return 1
    class_name, section, topic = sys.argv[1], sys.argv[2], sys.argv[3]
    cfg = load_config()
    threshold = cfg.getfloat("recognition", "threshold", fallback=0.85)

    try:
        import mysql.connector
    except ImportError:
        print("Missing package. Run: pip install -r requirements.txt")
        return 1

    try:
        db = mysql.connector.connect(
            host=cfg.get("db", "host", fallback="localhost"),
            user=cfg.get("db", "user", fallback="root"),
            password=cfg.get("db", "password", fallback=""),
            database=cfg.get("db", "name", fallback="class_attendance_system"),
        )
    except mysql.connector.Error as exc:
        print(f"Cannot connect to the database: {exc}")
        return 1
    cursor = db.cursor()

    cursor.execute(
        "SELECT id, name, photo, email FROM students WHERE class=%s AND section=%s",
        (class_name, section),
    )
    students = cursor.fetchall()
    if not students:
        print(f"No students are enrolled in {class_name}-{section}. Enroll students first (class and section must match exactly).")
        return 1
    print(f"Loaded {len(students)} students for {class_name}-{section}")

    cascade = cv2.CascadeClassifier(cv2.data.haarcascades + "haarcascade_frontalface_default.xml")
    if cascade.empty():
        print("Failed to load the Haar cascade. Reinstall opencv-python.")
        return 1

    # Prepare every student's reference face ONCE, not for every frame.
    references, names = {}, {}
    for sid, name, photo, _email in students:
        names[sid] = name
        ref = load_reference(cascade, os.path.join(PHOTO_DIR, photo)) if photo else None
        if ref is None:
            print(f"Warning: no usable face in the photo of {name}; they will be marked absent. Re-enroll with a clearer photo.")
        else:
            references[sid] = ref
    if not references:
        print("None of the enrolled photos contain a detectable face.")
        return 1

    cap = open_camera()
    if cap is None:
        print("Camera not available. Close other apps using it and check Windows camera privacy settings.")
        return 1
    print("Camera open. Press 'q' in the camera window to finish.")

    hits = {}            # student_id -> number of frames they were recognised in
    present_ids = set()

    while True:
        ok, frame = cap.read()
        if not ok:
            print("Failed to read a frame from the camera.")
            break

        gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)
        for (x, y, w, h) in detect_faces(cascade, gray, 60):
            face = prepare_face(gray[y:y + h, x:x + w])
            sid, score, runner_up = best_match(face, references)

            color, label = (255, 255, 255), ""
            if sid is not None and score >= threshold and score - runner_up >= MATCH_MARGIN:
                hits[sid] = hits.get(sid, 0) + 1
                if hits[sid] >= CONFIRM_FRAMES:
                    present_ids.add(sid)
                if sid in present_ids:
                    color, label = (0, 200, 0), f"{names[sid]} (Present)"
                else:
                    color, label = (0, 200, 255), f"{names[sid]}..."
            cv2.rectangle(frame, (x, y), (x + w, y + h), color, 2)
            if label:
                cv2.putText(frame, label, (x, max(y - 10, 20)), cv2.FONT_HERSHEY_SIMPLEX, 0.7, color, 2)
            if sid is not None:   # closest enrolled student + score, so you can tune [recognition] threshold
                cv2.putText(frame, f"{names[sid]}: {score:.2f}", (x, y + h + 20),
                            cv2.FONT_HERSHEY_SIMPLEX, 0.5, (255, 255, 255), 1)

        cv2.putText(frame, f"Present {len(present_ids)}/{len(students)}   (q = finish)", (10, 28),
                    cv2.FONT_HERSHEY_SIMPLEX, 0.7, (255, 255, 255), 2)
        cv2.imshow("Attendance", frame)
        if cv2.waitKey(1) & 0xFF == ord("q"):
            break

    cap.release()
    cv2.destroyAllWindows()

    # Save everyone in one go.
    now = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    rows = [
        (sid, class_name, section, topic, "present" if sid in present_ids else "absent", now)
        for sid, _name, _photo, _email in students
    ]
    cursor.executemany(
        "INSERT INTO attendance (student_id, class, section, topic, status, marked_at) VALUES (%s,%s,%s,%s,%s,%s)",
        rows,
    )
    db.commit()

    present_names = sorted(names[s] for s in present_ids)
    absentees = [(name, email) for sid, name, _photo, email in students if sid not in present_ids]
    print("Present: " + (", ".join(present_names) if present_names else "nobody"))
    print("Absent:  " + (", ".join(n for n, _ in absentees) if absentees else "nobody"))

    send_absent_emails(cfg, absentees, topic)

    cursor.close()
    db.close()
    print(f"RESULT present={len(present_ids)} total={len(students)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
