# backend/python/diagnose_style.py

import sys
import re
import mysql.connector
from collections import Counter
import json

def get_db_config():
    """Parses the PHP config file to get database credentials."""
    config = {}
    try:
        with open('../php/config.php', 'r') as f:
            content = f.read()
            # Use regex to find the define statements
            matches = re.findall(r"define\('DB_([A-Z_]+)',\s*'([^']*)'\);", content)
            for match in matches:
                key = match[0].lower()
                value = match[1]
                config[key] = value
    except FileNotFoundError:
        print("Error: config.php not found. Make sure this script is in the correct directory.")
        sys.exit(1)
    
    # Map to what mysql.connector expects
    return {
        'host': config.get('server'),
        'user': config.get('username'),
        'password': config.get('password'),
        'database': config.get('database')
    }

def diagnose_learning_style(student_id):
    """Analyzes student activity to diagnose a learning style."""
    db_config = get_db_config()
    
    try:
        conn = mysql.connector.connect(**db_config)
        cursor = conn.cursor(dictionary=True)

        # 1. Analyze study_plan_tasks (task types) from the last 30 days
        query_tasks = """
            SELECT spt.task_type 
            FROM study_plan_tasks spt
            JOIN study_plans sp ON spt.plan_id = sp.id
            WHERE sp.student_id = %s AND sp.due_date >= CURDATE() - INTERVAL 30 DAY
        """
        cursor.execute(query_tasks, (student_id,))
        tasks = cursor.fetchall()
        task_type_counts = Counter(task['task_type'] for task in tasks if task['task_type'])

        # 2. Analyze bookmarked resources (resource types)
        query_bookmarks = """
            SELECT r.type 
            FROM student_bookmarks sb
            JOIN resources r ON sb.resource_id = r.id
            WHERE sb.student_id = %s
        """
        cursor.execute(query_bookmarks, (student_id,))
        bookmarks = cursor.fetchall()
        # The 'type' in resources can be 'Video', 'PDF', 'Link', etc.
        resource_type_counts = Counter(bookmark['type'] for bookmark in bookmarks if bookmark['type'])

        # 3. Analyze focus session duration
        query_sessions = "SELECT AVG(duration_minutes) as avg_duration FROM focus_sessions WHERE student_id = %s AND start_time >= CURDATE() - INTERVAL 30 DAY"
        cursor.execute(query_sessions, (student_id,))
        session_data = cursor.fetchone()
        avg_session_duration = session_data['avg_duration'] if session_data and session_data['avg_duration'] else 0

        # Simple Rule-Based Diagnosis Logic
        style_scores = {'Visual': 0, 'Reading': 0, 'Practice': 0, 'Mixed': 0}

        # Score from tasks
        style_scores['Reading'] += task_type_counts.get('reading', 0)
        style_scores['Practice'] += task_type_counts.get('practice', 0)
        style_scores['Visual'] += task_type_counts.get('watching', 0)
        style_scores['Reading'] += task_type_counts.get('review', 0) # Review is often reading-based

        # Score from bookmarks
        style_scores['Visual'] += resource_type_counts.get('Video', 0)
        style_scores['Visual'] += resource_type_counts.get('simulation', 0)
        style_scores['Reading'] += resource_type_counts.get('PDF', 0)
        style_scores['Reading'] += resource_type_counts.get('Article', 0)
        style_scores['Practice'] += resource_type_counts.get('interactive', 0)

        # Adjust based on session duration
        if avg_session_duration > 45: # Long sessions
            style_scores['Reading'] += 2
        elif avg_session_duration < 20 and avg_session_duration > 0: # Short bursts
            style_scores['Practice'] += 1

        # Determine dominant style
        if not any(style_scores.values()):
            return "Pending" # Not enough data

        # If multiple styles are high, it's mixed
        sorted_styles = sorted(style_scores.items(), key=lambda item: item[1], reverse=True)
        if len(sorted_styles) > 1 and sorted_styles[0][1] > 0 and sorted_styles[0][1] == sorted_styles[1][1]:
            dominant_style = "Mixed"
        else:
            dominant_style = sorted_styles[0][0]
            
        return dominant_style

    except mysql.connector.Error as err:
        print(f"Database Error: {err}")
        return "Error"
    finally:
        if 'conn' in locals() and conn.is_connected():
            cursor.close()
            conn.close()

def update_student_style(student_id, style):
    """Updates the learning_style_id in the students table."""
    db_config = get_db_config()
    style_map = {'Visual': 1, 'Reading': 2, 'Practice': 3, 'Mixed': 4, 'Pending': None} # Assumes an ID mapping
    learning_style_id = style_map.get(style)

    if learning_style_id is None and style != "Pending":
        print(f"Invalid style determined: {style}")
        return

    try:
        conn = mysql.connector.connect(**db_config)
        cursor = conn.cursor()
        
        # This is a placeholder mapping. A real app should have a learning_styles_map table.
        # From schema.sql, we have learning_styles_map. I will assume it is populated with:
        # 1: Visual, 2: Reading/Writing, 3: Kinesthetic/Practice, 4: Multimodal/Mixed
        
        # Let's adjust the map based on schema
        style_map = {'Visual': 1, 'Reading': 2, 'Practice': 3, 'Mixed': 4}
        learning_style_id = style_map.get(style)

        if learning_style_id:
            query = "UPDATE students SET learning_style_id = %s WHERE id = %s"
            cursor.execute(query, (learning_style_id, student_id))
            conn.commit()
            print(f"Successfully updated student {student_id} to learning style ID: {learning_style_id} ({style})")
        else:
            print(f"Not enough data to determine a style for student {student_id}. Result: {style}")

    except mysql.connector.Error as err:
        print(f"Database Error on update: {err}")
    finally:
        if 'conn' in locals() and conn.is_connected():
            cursor.close()
            conn.close()


if __name__ == "__main__":
    if len(sys.argv) != 2:
        print("Usage: python diagnose_style.py <student_id>")
        sys.exit(1)

    student_id_arg = sys.argv[1]
    diagnosed_style = diagnose_learning_style(student_id_arg)
    
    if diagnosed_style not in ["Error", "Pending"]:
        update_student_style(student_id_arg, diagnosed_style)
    else:
        print(f"Diagnosis for student {student_id_arg} resulted in: {diagnosed_style}")