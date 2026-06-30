# backend/python/ai_classifier.py

import sys
import json

CATEGORIES = {
    "ai_tools": {
        "Study Planner": ["study plan", "planner", "schedule", "organize learning"],
        "Content Generator": ["generate content", "writing assistant", "article writer", "blog post", "copywriting"],
        "Summarizer": ["summarize", "text summary", "condense", "paraphrase"],
        "Research Assistant": ["research paper", "academic search", "data analysis", "literature review"],
        "Language Learning": ["language tutor", "learn language", "grammar check", "translation"],
        "Coding Assistant": ["code generator", "debug", "programming help", "IDE integration"],
        "Image Generation": ["generate image", "art generator", "picture", "visual content"],
        "Video Editing": ["edit video", "video creator", "animation"],
        "Productivity": ["task management", "time management", "focus", "efficiency"],
        "Note Taking": ["notes", "memo", "transcription", "capture ideas"],
        "Data Analysis": ["analyze data", "statistics", "report generation"],
        "Presentation": ["presentation maker", "slide creator", "pitch deck"],
        "Flashcards": ["flashcards", "memorize", "spaced repetition"],
        "Exam Prep": ["exam preparation", "quiz", "test practice"],
    },
    "websites": {
        "Educational Portal": ["educational platform", "learning portal", "online education", "courses"],
        "Practice Questions": ["practice tests", "mock exams", "quiz bank", "solve problems"],
        "News": ["news updates", "current events", "daily news", "headlines"],
        "Reference": ["dictionary", "encyclopedia", "definitions", "thesaurus"],
        "Tutorials": ["how-to guides", "step-by-step", "learning tutorials"],
        "Online Courses": ["online course", "MOOC", "certificate program"],
        "Forums": ["discussion board", "community forum", "Q&A"],
        "Career Resources": ["job search", "career guidance", "resume builder"],
        "Government Information": ["government services", "official documents", "public information"],
        "Coding Resources": ["coding tutorials", "programming challenges", "developer tools"],
        "Design Resources": ["graphic design", "UI/UX", "templates", "fonts"],
        "E-learning": ["e-learning", "virtual classroom"],
        "Academic Journals": ["academic papers", "scholarly articles"],
    }
}

def classify_text(description, item_type="ai_tools"):
    """
    Classifies a given text description into a category based on keywords.
    """
    description_lower = description.lower()
    
    type_categories = CATEGORIES.get(item_type, {})

    # Check for specific keywords
    for category, keywords in type_categories.items():
        for keyword in keywords:
            if keyword in description_lower:
                return category
    
    return "General" # Default category if no specific keywords match

if __name__ == "__main__":
    if len(sys.argv) > 2:
        item_type = sys.argv[1] # 'ai_tools' or 'websites'
        description = sys.argv[2]
        
        predicted_category = classify_text(description, item_type)
        print(predicted_category)
    else:
        print(json.dumps({"error": "Usage: python ai_classifier.py <item_type> <description>"}))
        sys.exit(1)
