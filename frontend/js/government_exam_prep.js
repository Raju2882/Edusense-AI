// frontend/js/government_exam_prep.js

document.addEventListener('DOMContentLoaded', function() {
    // Find the exam selection dropdown and the syllabus section.
    // Note: You might need to adjust these IDs to match your actual HTML.
    const examTypeSelect = document.getElementById('examType'); // Assuming the select has id="examType"
    const syllabusSection = document.getElementById('syllabus-upload-section'); // Assuming this is the div to show/hide

    if (!examTypeSelect || !syllabusSection) {
        console.error('Could not find exam selection or syllabus section elements. Please check the IDs in your HTML and JS file.');
        return;
    }

    // Function to toggle syllabus section visibility
    const toggleSyllabusSection = () => {
        // The value of the selected option.
        const selectedExam = examTypeSelect.value;

        // Show the syllabus section if an exam is selected (i.e., the value is not empty).
        // Hide it if the placeholder "Select Exam" is chosen.
        syllabusSection.style.display = (selectedExam && selectedExam !== "") ? 'block' : 'none';
    };

    // Add an event listener to the dropdown to run the function on change
    examTypeSelect.addEventListener('change', toggleSyllabusSection);

    // Also run the function on page load to set the initial state correctly
    toggleSyllabusSection();
});