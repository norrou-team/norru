#!/usr/bin/env python3
import mysql.connector, subprocess, time

db = mysql.connector.connect(host="localhost", user="root", password="", database="kimrah")
cursor = db.cursor(dictionary=True)

# récupères boutiques
cursor.execute("SELECT id FROM tbl_boutiques")
boutiques = [r['id'] for r in cursor.fetchall()]

# récupères users actifs (optionnel)
cursor.execute("SELECT DISTINCT cust_id FROM tbl_user_activity WHERE cust_id IS NOT NULL")
users = [r['cust_id'] for r in cursor.fetchall()]

for b in boutiques:
    # update global recommendations
    subprocess.run(["py","recommender.py", str(b), "0"])
    time.sleep(0.5)
    # optionally update a few active users for this boutique
    for u in users[:50]:  # limite pour ne pas exploser
        subprocess.run(["py","recommender.py", str(b), str(u)])
        time.sleep(0.2)

cursor.close()
db.close()
