import sys
import json
import random
from datetime import datetime, timedelta

def generate_study_plan(learning_style, all_subjects, weak_subjects, exam_date_str, daily_hours, syllabus_data=None, review_interval_days=3, buffer_days_percentage=0.10):
    """
    Generates a personalized study plan, now enhanced with syllabus data.
    """
    
    # 1. Calculate time frame
    exam_date = datetime.strptime(exam_date_str, '%Y-%m-%d')
    today = datetime.now()
    days_until_exam = (exam_date - today).days

    if days_until_exam < 1:
        return []

    # 2. Process syllabus data if available
    subjects_from_syllabus = {}
    if syllabus_data:
        for subj_entry in syllabus_data:
            subject_name = subj_entry.get('name')
            topics = subj_entry.get('topics', [])
            if subject_name and topics:
                subjects_from_syllabus[subject_name] = topics
        # If syllabus data is provided, use its subjects as the primary list
        all_subjects = list(subjects_from_syllabus.keys())
        # Filter weak_subjects to only include those present in the syllabus
        weak_subjects = [s for s in weak_subjects if s in all_subjects]


    if not all_subjects:
        return [] # No subjects to plan for

    # 3. Allocate study sessions - Give more weight to weak subjects
    subject_weights = {subj: 1 for subj in all_subjects}
    for subj in weak_subjects:
        if subj in subject_weights:
            subject_weights[subj] += 1.5 # Weak subjects get 2.5x weight

    total_weight = sum(subject_weights.values())
    total_study_sessions = days_until_exam * daily_hours

    # Apply buffer days percentage
    total_study_sessions = total_study_sessions * (1 - buffer_days_percentage)

    plan = []

    # 4. Define learning style actions
    style_actions = {
        'Visual': [
            "Watch a video lecture on {topic} for {subject}",
            "Create a mind map for {topic} in {subject}",
            "Draw diagrams to illustrate key concepts of {topic} in {subject}"
        ],
        'Auditory': [
            "Listen to a podcast about {topic} for {subject}",
            "Explain the main ideas of {topic} in {subject} to a friend",
            "Record yourself summarizing {topic} in {subject} and listen back"
        ],
        'Reading/Writing': [
            "Summarize text on {topic} for {subject}",
            "Write flashcards for key terms of {topic} in {subject}",
            "Create a detailed outline for {topic} in {subject}"
        ],
        'Kinesthetic': [
            "Find a practical exercise for {topic} in {subject}",
            "Build a model related to {topic} in {subject}",
            "Do a hands-on experiment for {topic} in {subject}"
        ]
    }

    multimodal_actions = []
    for style, acts in style_actions.items():
        multimodal_actions.extend(acts)

    if learning_style == 'Multimodal':
        actions = multimodal_actions
    else:
        actions = style_actions.get(learning_style, ["Review the material for {topic} in {subject}"])
    
    review_actions = [
        "Review key concepts of {topic} from previous sessions in {subject}",
        "Practice problems for {topic} in {subject}",
        "Self-quiz on {topic} in {subject}"
    ]

    # 5. Distribute tasks over the available days
    current_date = today
    tasks_scheduled_per_subject = {subj: 0 for subj in all_subjects}
    
    # Create a pool of topics to draw from, ensuring each subject's topics are represented
    topic_pool = []
    for subj_name in all_subjects:
        if subj_name in subjects_from_syllabus and subjects_from_syllabus[subj_name]:
            for topic in subjects_from_syllabus[subj_name]:
                topic_pool.append({'subject': subj_name, 'topic': topic})
        else:
            # Fallback if a subject from `all_subjects` isn't in syllabus_data
            topic_pool.append({'subject': subj_name, 'topic': f"General review of {subj_name}"})

    if not topic_pool:
        return [] # No topics to generate tasks for

    # Shuffle the topic pool to distribute tasks across subjects
    random.shuffle(topic_pool)
    
    # Distribute tasks
    tasks_to_schedule = []
    for _ in range(int(total_study_sessions)):
        if not topic_pool: # Replenish if needed, or if original pool was too small
             for subj_name in all_subjects:
                if subj_name in subjects_from_syllabus and subjects_from_syllabus[subj_name]:
                    for topic in subjects_from_syllabus[subj_name]:
                        topic_pool.append({'subject': subj_name, 'topic': topic})
                else:
                    topic_pool.append({'subject': subj_name, 'topic': f"General review of {subj_name}"})
             random.shuffle(topic_pool)
        
        if topic_pool:
            tasks_to_schedule.append(topic_pool.pop(0)) # Pop from shuffled pool
        else:
            break # No topics left

    # Now assign dates and actions
    tasks_since_last_review = 0
    topic_index = 0
    while current_date.date() < exam_date.date() and topic_index < len(tasks_to_schedule):
        
        # Schedule review if due
        if tasks_since_last_review >= review_interval_days and len(all_subjects) > 1:
            if (current_date + timedelta(days=1)).date() >= exam_date.date():
                break
            current_date += timedelta(days=1)
            review_item = random.choice(tasks_to_schedule) # Pick a random existing task for review
            plan.append({
                'subject': review_item['subject'],
                'task_description': random.choice(review_actions).format(topic=review_item['topic'], subject=review_item['subject']),
                'due_date': current_date.strftime('%Y-%m-%d'),
                'status': 'Pending'
            })
            tasks_since_last_review = 0

        # Schedule regular task
        if (current_date + timedelta(days=1)).date() >= exam_date.date():
            break
        
        current_date += timedelta(days=1)
        current_item = tasks_to_schedule[topic_index]
        topic_index += 1

        task_description = random.choice(actions).format(topic=current_item['topic'], subject=current_item['subject'])

        plan.append({
            'subject': current_item['subject'],
            'task_description': task_description,
            'due_date': current_date.strftime('%Y-%m-%d'),
            'status': 'Pending'
        })
        tasks_since_last_review += 1
    
    # Sort the plan by date
    plan.sort(key=lambda x: x['due_date'])
    
    return plan


if __name__ == "__main__":
    # Expects arguments: learning_style, all_subjects_str, weak_subjects_str, exam_date_str, daily_hours, syllabus_data_file_path
    # Optional: review_interval_days, buffer_days_percentage
    if len(sys.argv) < 7: # Now expects at least 6 + 1 (script name) = 7 arguments
        print(json.dumps({"error": "Invalid number of arguments provided. Expected: learning_style, all_subjects, weak_subjects, exam_date, daily_hours, syllabus_data_file_path [review_interval_days] [buffer_days_percentage]"}));
        sys.exit(1)

    try:
        # Extract arguments
        _, style, all_subjects_str, weak_subjects_str, exam_date, hours, syllabus_data_file_path = sys.argv[:7]
        
        review_interval = 3 # Default value
        if len(sys.argv) > 7:
            review_interval = int(sys.argv[7])
        
        buffer_percentage = 0.10 # Default value
        if len(sys.argv) > 8:
            buffer_percentage = float(sys.argv[8])

        all_subjects = [s.strip() for s in all_subjects_str.split(',') if s.strip()]
        weak_subjects = [s.strip() for s in weak_subjects_str.split(',') if s.strip()]
        daily_hours = int(hours)
        
        # Read syllabus data from the provided file path
        with open(syllabus_data_file_path, 'r') as f:
            syllabus_data = json.load(f)

        generated_plan = generate_study_plan(style, all_subjects, weak_subjects, exam_date, daily_hours, syllabus_data, review_interval, buffer_percentage)
        
        print(json.dumps(generated_plan))

    except FileNotFoundError:
        print(json.dumps({"error": f"Syllabus data file not found at: {syllabus_data_file_path}"}))
        sys.exit(1)
    except json.JSONDecodeError:
        print(json.dumps({"error": "Failed to decode syllabus data from file. Ensure it's valid JSON."}))
        sys.exit(1)
    except Exception as e:
        print(json.dumps({"error": f"An error occurred: {str(e)}"}))
        sys.exit(1)

