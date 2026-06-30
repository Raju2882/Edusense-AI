# backend/python/extract_syllabus.py

import sys
import json
import PyPDF2 # pip install PyPDF2 (or pdfminer.six if PyPDF2 has issues with some PDFs)

def extract_text_from_pdf(pdf_path):
    """
    Extracts text from a given PDF file.
    """
    text_content = ""
    try:
        with open(pdf_path, 'rb') as file:
            reader = PyPDF2.PdfReader(file)
            for page_num in range(len(reader.pages)):
                page = reader.pages[page_num]
                text_content += page.extract_text() + "\n"
        return text_content
    except Exception as e:
        return json.dumps({"error": f"Error extracting text from PDF: {str(e)}"})

def detect_subjects(text):
    """
    Attempts to detect subjects and topics from the extracted text using rule-based parsing.
    Returns a JSON-serializable dictionary.
    """
    subjects_data = []
    current_subject = None
    
    lines = [line.strip() for line in text.split('\n') if line.strip()]

    for line in lines:
        # Heuristic 1: Look for lines that might indicate a new subject/chapter
        if any(line.lower().startswith(kw) for kw in ["chapter", "unit", "module", "section"]) or \
           (len(line.split()) < 5 and line.isupper()) or \
           (len(line.split()) < 7 and line.istitle() and not line.endswith('.')):
            
            # If there was a previous subject, add it to the list
            if current_subject:
                subjects_data.append(current_subject)
            
            # Start a new subject
            current_subject = {"name": line, "topics": []}
        
        # Heuristic 2: Look for lines that might indicate topics (bullet points, numbers, indentation)
        elif current_subject and (line.startswith('- ') or line.startswith('* ') or
                                 (len(line) > 2 and line[0].isdigit() and line[1] == '.') or
                                 line.startswith('  ')): # Simple indentation check
            
            # Add topic if it's not a duplicate of the subject name and not too short
            if line.lower() != current_subject["name"].lower() and len(line) > 5:
                current_subject["topics"].append(line)
        
        # Heuristic 3: If no subject yet, treat first few meaningful lines as topics or initial context
        elif not current_subject and len(subjects_data) < 1: # Only for initial lines
            if len(line) > 10 and not line.endswith('.'): # Avoid very short or end-of-sentence lines
                if not subjects_data: # If no subjects yet, create a default "Introduction"
                    current_subject = {"name": "Introduction", "topics": []}
                current_subject["topics"].append(line)


    if current_subject: # Add the last subject
        subjects_data.append(current_subject)
        
    # Fallback if no structured subjects were found
    if not subjects_data and text:
        # Return the first 5-10 meaningful lines as general topics if no structure detected
        fallback_topics = [l for l in lines[:10] if len(l) > 15]
        if fallback_topics:
            subjects_data.append({"name": "General Content", "topics": fallback_topics})
        else:
            subjects_data.append({"name": "Unstructured Content", "topics": [text[:500] + "..." if len(text) > 500 else text]})


    return subjects_data

if __name__ == "__main__":
    if len(sys.argv) > 1:
        pdf_file_path = sys.argv[1]
        extracted_text = extract_text_from_pdf(pdf_file_path)
        
        if isinstance(extracted_text, dict) and "error" in extracted_text:
            print(json.dumps(extracted_text)) # Print the JSON error directly
            sys.exit(1)
        
        # Here we add sophisticated subject detection
        detected_subjects_info = detect_subjects(extracted_text)
        
        # Output as JSON for PHP to parse easily
        print(json.dumps({
            "success": True,
            "extracted_text": extracted_text,
            "detected_subjects_json": detected_subjects_info
        }))
    else:
        print(json.dumps({"error": "No PDF file path provided."}))
        sys.exit(1)
