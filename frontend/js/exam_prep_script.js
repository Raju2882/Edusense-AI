document.addEventListener('DOMContentLoaded', function() {
    const examTypeSelect = document.getElementById('examType');
    const examSearchInput = document.getElementById('examSearchInput');
    const customExamNameDiv = document.getElementById('customExamNameDiv');
    const customExamNameInput = document.getElementById('customExamName');
    const examYearSelect = document.getElementById('examYear');
    const examMonthSelect = document.getElementById('examMonth');
    const examDaySelect = document.getElementById('examDay');
    const notSureExactDayCheckbox = document.getElementById('notSureExactDay');
    const examDateDisplay = document.getElementById('examDateDisplay');
    const displayExamSelected = document.getElementById('displayExamSelected');
    const displayExamDate = document.getElementById('displayExamDate');
    const displayDaysRemaining = document.getElementById('displayDaysRemaining');
    const generatePlanBtn = document.getElementById('generatePlanBtn');
    const knowAboutExamBtn = document.getElementById('knowAboutExamBtn');
    const examDetailsModal = new bootstrap.Modal(document.getElementById('examDetailsModal'));
    const examDetailsContent = document.getElementById('examDetailsContent');
    const subjectSyllabusContainer = document.getElementById('subjectSyllabusContainer');

    const originalExamOptions = Array.from(examTypeSelect.options).map(option => ({
        value: option.value,
        text: option.textContent
    }));

    examSearchInput.addEventListener('input', function() {
        const searchText = this.value.toLowerCase();
        examTypeSelect.innerHTML = '';
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = '-- Select Exam --';
        examTypeSelect.appendChild(defaultOption);
        originalExamOptions.forEach(optionData => {
            if (optionData.value === '' || optionData.value === 'Other' || optionData.text.toLowerCase().includes(searchText)) {
                const option = document.createElement('option');
                option.value = optionData.value;
                option.textContent = optionData.text;
                examTypeSelect.appendChild(option);
            }
        });
        if (examTypeSelect.querySelector(`option[value="${examTypeSelect.dataset.previousValue}"]`)) {
            examTypeSelect.value = examTypeSelect.dataset.previousValue;
        } else {
            examTypeSelect.value = '';
        }
    });

    examTypeSelect.addEventListener('focus', function() {
        this.dataset.previousValue = this.value;
    });

    const studyHoursInput = document.getElementById('studyHours');
    const weakSubjectsInput = document.getElementById('weakSubjects');
    const difficultyLevelRadios = document.querySelectorAll('input[name="difficultyLevel"]');
    const studyPlanOutputSection = document.querySelector('.study-plan-output-section');
    const studyPlanTableBody = studyPlanOutputSection.querySelector('tbody');
    const weeklyProgressBar = studyPlanOutputSection.querySelector('.progress-bar');
    const summaryStudyHours = studyPlanOutputSection.querySelector('#summaryStudyHours');
    const summaryTopicsCovered = studyPlanOutputSection.querySelector('#summaryTopicsCovered');
    const websiteRecommendationsSection = document.querySelector('.website-recommendations-section');
    const websiteRecommendationsGrid = websiteRecommendationsSection.querySelector('#websiteRecommendationsGrid');
    const aiToolRecommendationsSection = document.querySelector('.ai-tool-recommendations-section');
    const aiToolRecommendationsGrid = aiToolRecommendationsSection.querySelector('#aiToolRecommendationsGrid');
    const successFailureAnalysisSection = document.querySelector('.success-failure-analysis-section');
    const competitionLevelSpan = successFailureAnalysisSection.querySelector('#competitionLevel');
    const approxApplicantsSpan = successFailureAnalysisSection.querySelector('#approxApplicants');
    const approxSeatsSpan = successFailureAnalysisSection.querySelector('#approxSeats');
    const successRateSpan = successFailureAnalysisSection.querySelector('#successRate');
    const failureReasonsList = successFailureAnalysisSection.querySelector('#failureReasons');
    const examBenefitsSection = document.querySelector('.exam-benefits-section');
    const benefitsGrid = examBenefitsSection.querySelector('#benefitsGrid');
    const aiStudyTipsSection = document.querySelector('.ai-study-tips-section');
    const studyTipsGrid = aiStudyTipsSection.querySelector('#studyTipsGrid');

    function fetchAndDisplaySubjects(examName) {
        if (!examName || examName === 'Other') {
            subjectSyllabusContainer.innerHTML = '<p class="text-muted p-4">Select an exam to see subject-wise syllabus upload options.</p>';
            return;
        }

        subjectSyllabusContainer.innerHTML = `<div class="p-4"><div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading subjects...</span></div></div>`;

        fetch(`backend/php/fetch_exam_details.php?examType=${encodeURIComponent(examName)}`)
            .then(response => response.json())
            .then(data => {
                subjectSyllabusContainer.innerHTML = '';
                if (data.success && data.examDetails && data.examDetails.requiredSubjects && data.examDetails.requiredSubjects.length > 0) {
                    const subjects = data.examDetails.requiredSubjects;
                    subjects.forEach(subject => {
                        const subjectId = subject.replace(/\s+/g, '-').toLowerCase();
                        const inputGroup = document.createElement('div');
                        inputGroup.classList.add('mb-2');
                        inputGroup.innerHTML = `
                            <div class="d-flex justify-content-between align-items-center p-2 bg-white rounded border">
                                <label for="syllabus-${subjectId}" class="form-label fw-bold mb-0 small">${subject}</label>
                                <input class="form-control form-control-sm w-50" type="file" id="syllabus-${subjectId}" name="syllabusPdfs[]" accept=".pdf">
                            </div>
                        `;
                        subjectSyllabusContainer.appendChild(inputGroup);
                    });
                } else {
                    subjectSyllabusContainer.innerHTML = `<p class="text-danger p-4">Could not load subjects for "${examName}". Please upload a general syllabus file if available.</p>`;
                    const fallbackInput = document.createElement('div');
                    fallbackInput.innerHTML = `<input class="form-control" type="file" name="syllabusPdfs[]" accept=".pdf" multiple>`;
                    subjectSyllabusContainer.appendChild(fallbackInput);
                }
            })
            .catch(error => {
                console.error('Error fetching subjects:', error);
                subjectSyllabusContainer.innerHTML = `<p class="text-danger p-4">An error occurred while fetching subjects.</p>`;
            });
    }

    examTypeSelect.addEventListener('change', function() {
        if (this.value === 'Other') {
            customExamNameDiv.style.display = 'block';
            subjectSyllabusContainer.innerHTML = '<p class="text-muted p-4">Enter a custom exam name to proceed.</p>';
        } else {
            customExamNameDiv.style.display = 'none';
            fetchAndDisplaySubjects(this.value);
        }
    });
    
    customExamNameInput.addEventListener('change', function() {
        if (examTypeSelect.value === 'Other' && this.value.trim() !== '') {
            fetchAndDisplaySubjects(this.value.trim());
        }
    });

    function populateDays() {
        const year = parseInt(examYearSelect.value);
        const month = parseInt(examMonthSelect.value);
        let daysInMonth = new Date(year, month, 0).getDate();
        const selectedDay = parseInt(examDaySelect.value);
        examDaySelect.innerHTML = '';
        for (let i = 1; i <= daysInMonth; i++) {
            const option = document.createElement('option');
            option.value = i;
            option.textContent = i;
            examDaySelect.appendChild(option);
        }
        if (selectedDay && selectedDay <= daysInMonth) {
            examDaySelect.value = selectedDay;
        } else {
            examDaySelect.value = 1;
        }
        if (notSureExactDayCheckbox.checked) {
            examDaySelect.value = daysInMonth;
            examDaySelect.disabled = true;
        } else {
            examDaySelect.disabled = false;
        }
    }

    examYearSelect.addEventListener('change', populateDays);
    examMonthSelect.addEventListener('change', populateDays);
    notSureExactDayCheckbox.addEventListener('change', function() {
        if (this.checked) {
            const year = parseInt(examYearSelect.value);
            const month = parseInt(examMonthSelect.value);
            const daysInMonth = new Date(year, month, 0).getDate();
            examDaySelect.value = daysInMonth;
            examDaySelect.disabled = true;
        } else {
            examDaySelect.disabled = false;
        }
    });

    populateDays();
    fetchAndDisplaySubjects(examTypeSelect.value);

    knowAboutExamBtn.addEventListener('click', function() {
        const selectedExamType = examTypeSelect.value;
        let examNameForDetails = selectedExamType;
        if (selectedExamType === 'Other' && customExamNameInput.value) {
            examNameForDetails = customExamNameInput.value;
        } else if (!selectedExamType) {
            examDetailsContent.innerHTML = `<p class="text-center text-muted w-100">Please select an exam first.</p>`;
            examDetailsModal.show();
            return;
        }
        examDetailsContent.innerHTML = `<p class="text-center w-100"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div> Loading exam details...</p>`;
        examDetailsModal.show();
        fetch(`backend/php/fetch_exam_details.php?examType=${encodeURIComponent(examNameForDetails)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.examDetails) {
                    const details = data.examDetails;
                    examDetailsContent.innerHTML = `
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-graduation-cap me-2"></i>Exam Name</h5><p class="card-text">${details.examName}</p></div></div></div>
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-user-check me-2"></i>Eligibility & Age Limit</h5><p class="card-text">${details.eligibility}</p></div></div></div>
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-calendar-alt me-2"></i>Year-wise Exam Schedule</h5><ul class="list-unstyled">${details.schedule.map(item => `<li><strong>${item.year}:</strong> ${item.dates}</li>`).join('')}</ul></div></div></div>
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-money-bill-wave me-2"></i>Salary Range / Pay Scale</h5><p class="card-text">${details.salaryRange}</p></div></div></div>
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-chart-line me-2"></i>Success / Failure Ratio</h5><p class="card-text"><strong>Success:</strong> ${details.successRatio}<br><strong>Failure:</strong> ${details.failureRatio}</p></div></div></div>
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-book me-2"></i>Required Subjects</h5><p class="card-text">${details.requiredSubjects.join(', ')}</p></div></div></div>
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-globe me-2"></i>Recommended Websites & AI Tools</h5><ul class="list-unstyled">${details.recommendedResources.map(res => `<li><a href="${res.link}" target="_blank">${res.name}</a> (${res.type})</li>`).join('')}</ul></div></div></div>
                        <div class="col-md-6 mb-4"><div class="card h-100 shadow-sm border-0 rounded-3"><div class="card-body"><h5 class="card-title text-primary"><i class="fas fa-chalkboard-teacher me-2"></i>Top Coaching Recommendations</h5><ul class="list-unstyled">${details.coachingRecommendations.map(coaching => `<li>${coaching}</li>`).join('')}</ul></div></div></div>`;
                } else {
                    examDetailsContent.innerHTML = `<p class="text-center text-danger w-100">Could not load details for "${examNameForDetails}". ${data.message || ''}</p>`;
                }
            })
            .catch(error => {
                console.error('Error fetching exam details:', error);
                examDetailsContent.innerHTML = `<p class="text-center text-danger w-100">An error occurred while fetching exam details.</p>`;
            });
    });

    generatePlanBtn.addEventListener('click', function(event) {
        event.preventDefault();
        const formData = new FormData();
        formData.append('examType', examTypeSelect.value);
        formData.append('customExamName', customExamNameInput.value);
        formData.append('examYear', examYearSelect.value);
        formData.append('examMonth', examMonthSelect.value);
        formData.append('examDay', examDaySelect.value);
        formData.append('notSureExactDay', notSureExactDayCheckbox.checked);
        formData.append('studyHours', studyHoursInput.value);
        formData.append('weakSubjects', weakSubjectsInput.value);

        const syllabusInputs = subjectSyllabusContainer.querySelectorAll('input[type="file"]');
        syllabusInputs.forEach(input => {
            if (input.files.length > 0) {
                // Correctly append each file to the 'syllabusPdfs[]' array key
                formData.append('syllabusPdfs[]', input.files[0]);
            }
        });

        let selectedDifficulty;
        for (const radio of difficultyLevelRadios) {
            if (radio.checked) {
                selectedDifficulty = radio.value;
                break;
            }
        }
        formData.append('difficultyLevel', selectedDifficulty);
        generatePlanBtn.textContent = 'Generating...';
        generatePlanBtn.disabled = true;

        fetch('backend/php/generate_exam_plan.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Restore output sections display
                document.querySelectorAll('.study-plan-output-section, .website-recommendations-section, .ai-tool-recommendations-section, .success-failure-analysis-section, .exam-benefits-section, .ai-study-tips-section').forEach(section => {
                    section.style.display = 'block';
                });

                const result = data.data;
                displayExamSelected.textContent = result.examSelected;
                displayExamDate.textContent = result.examDate;
                displayDaysRemaining.textContent = result.daysRemaining >= 0 ? result.daysRemaining : 'N/A (Date past)';
                examDateDisplay.style.display = 'block';
                studyPlanTableBody.innerHTML = '';
                let totalMinutes = 0;
                let topicsCoveredCount = 0;
                result.studyPlan.forEach((item, index) => { // Added index for unique ID
                    const row = studyPlanTableBody.insertRow();
                    row.insertCell().textContent = item.day;
                    row.insertCell().textContent = item.subject;
                    row.insertCell().textContent = item.topic;
                    row.insertCell().textContent = item.minutes;
                    
                    const statusCell = row.insertCell();
                    statusCell.textContent = item.status;
                    statusCell.id = `status-${index}`; // Add an ID to easily update status
                    
                    const actionCell = row.insertCell();
                    const button = document.createElement('button');
                    button.classList.add('btn', 'btn-sm', 'btn-success', 'mark-completed-btn');
                    button.dataset.index = index; // Store index for later use
                    button.innerHTML = `<i class="fas fa-check-circle me-1"></i>Mark Completed`;

                    // Add event listener to the button
                    button.addEventListener('click', function() {
                        statusCell.textContent = 'Completed';
                        statusCell.classList.remove('text-danger', 'text-warning'); // Remove other status styles
                        statusCell.classList.add('text-success', 'fw-bold'); // Optional: style completed status
                        button.disabled = true; // Disable button after marking completed
                        button.textContent = 'Completed';
                        button.classList.remove('btn-success');
                        button.classList.add('btn-secondary');
                        // Here you would typically send an AJAX request to update the backend
                        // For now, we only update the UI.
                        console.log(`Task ${item.topic} for ${item.subject} marked as completed.`);
                    });
                    actionCell.appendChild(button);
                    
                    totalMinutes += item.minutes;
                    topicsCoveredCount++;
                });
                weeklyProgressBar.style.width = '50%';
                weeklyProgressBar.setAttribute('aria-valuenow', 50);
                weeklyProgressBar.textContent = '50%';
                summaryStudyHours.textContent = `${(totalMinutes / 60).toFixed(1)} hours`;
                summaryTopicsCovered.textContent = topicsCoveredCount;

                websiteRecommendationsGrid.innerHTML = '';
                if(result.websiteRecommendations) {
                    result.websiteRecommendations.forEach(rec => {
                        const col = document.createElement('div');
                        col.classList.add('col');
                        col.innerHTML = `<div class="recommendation-card"><img src="${rec.icon}" alt="${rec.title} icon" class="icon mb-3"><h5>${rec.title}</h5><p>${rec.description}</p><a href="${rec.link}" class="btn btn-primary-blue btn-sm" target="_blank">Visit</a></div>`;
                        websiteRecommendationsGrid.appendChild(col);
                    });
                }

                aiToolRecommendationsGrid.innerHTML = '';
                if(result.aiToolRecommendations) {
                    result.aiToolRecommendations.forEach(tool => {
                        const col = document.createElement('div');
                        col.classList.add('col');
                        col.innerHTML = `<div class="recommendation-card"><img src="${tool.icon}" alt="${tool.title} icon" class="icon mb-3"><h5>${tool.title}</h5><p>${tool.explanation}</p></div>`;
                        aiToolRecommendationsGrid.appendChild(col);
                    });
                }
                
                if(result.successFailureAnalysis) {
                    competitionLevelSpan.textContent = result.successFailureAnalysis.competitionLevel;
                    approxApplicantsSpan.textContent = result.successFailureAnalysis.approxApplicants;
                    approxSeatsSpan.textContent = result.successFailureAnalysis.approxSeats;
                    successRateSpan.textContent = result.successFailureAnalysis.estimatedSuccessRate;
                    failureReasonsList.innerHTML = '';
                    result.successFailureAnalysis.whyFailureRateHigh.forEach(reason => {
                        const li = document.createElement('li');
                        li.textContent = reason;
                        failureReasonsList.appendChild(li);
                    });
                }

                benefitsGrid.innerHTML = '';
                if(result.examBenefits) {
                    result.examBenefits.forEach(benefit => {
                        const col = document.createElement('div');
                        col.classList.add('col');
                        col.innerHTML = `<div class="recommendation-card"><img src="${benefit.icon}" alt="${benefit.title} icon" class="icon mb-3"><h5>${benefit.title}</h5><p>${benefit.description}</p></div>`;
                        benefitsGrid.appendChild(col);
                    });
                }

                studyTipsGrid.innerHTML = '';
                if(result.aiStudyTips) {
                    result.aiStudyTips.forEach(tip => {
                        const col = document.createElement('div');
                        col.classList.add('col');
                        col.innerHTML = `<div class="recommendation-card"><img src="${tip.icon}" alt="${tip.title} icon" class="icon mb-3"><h5>${tip.title}</h5><p>${tip.description}</p></div>`;
                        studyTipsGrid.appendChild(col);
                    });
                }

            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            alert('An error occurred while generating the plan.');
        })
        .finally(() => {
            generatePlanBtn.textContent = 'Generate AI Study Plan';
            generatePlanBtn.disabled = false;
        });
    });

    // New Feature: Yearly Government Exam Recommendations
    const yearlyExamRecommendationsSection = document.getElementById('yearlyExamRecommendationsSection');
    const examYearSelector = document.getElementById('examYearSelector');
    const examRecommendationsGrid = document.getElementById('examRecommendationsGrid');
    const noExamsMessage = document.getElementById('noExamsMessage');

    async function fetchAndDisplayYearlyExams(year) {
        examRecommendationsGrid.innerHTML = ''; // Clear previous exams
        noExamsMessage.style.display = 'none'; // Hide no exams message

        // Show loading spinner
        examRecommendationsGrid.innerHTML = `
            <div class="col-12 text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 text-muted">Fetching exam recommendations for ${year}...</p>
            </div>
        `;

        try {
            const response = await fetch(`backend/php/fetch_yearly_exams.php?year=${year}`);
            const data = await response.json();

            if (data.success && data.exams.length > 0) {
                examRecommendationsGrid.innerHTML = ''; // Clear loading spinner
                data.exams.forEach(exam => {
                    const examCard = `
                        <div class="col">
                            <div class="card h-100 rounded-4 shadow-sm exam-recommendation-card">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title text-primary">${exam.name}</h5>
                                    ${exam.conducting_body !== 'Not Specified' ? `<p class="card-text mb-1"><strong>Body:</strong> ${exam.conducting_body}</p>` : ''}
                                    ${exam.eligibility_criteria !== 'Not Specified' ? `<p class="card-text mb-3"><strong>Eligibility:</strong> ${exam.eligibility_criteria}</p>` : ''}

                                    <div class="mt-auto">
                                        <p class="card-text mb-1">
                                            <span class="badge bg-danger me-2">Last Date:</span>
                                            <strong>${exam.application_last_date_formatted}</strong>
                                        </p>
                                        <p class="card-text mb-3">
                                            <span class="badge bg-success me-2">Exam Date:</span>
                                            <strong>${exam.exam_date_formatted}</strong>
                                        </p>
                                        ${exam.url ? `<a href="${exam.url}" target="_blank" class="btn btn-outline-primary btn-sm mt-2">Learn More</a>` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    examRecommendationsGrid.innerHTML += examCard;
                });
            } else {
                examRecommendationsGrid.innerHTML = ''; // Clear loading spinner
                noExamsMessage.style.display = 'block'; // Show no exams message
            }
        } catch (error) {
            console.error('Error fetching yearly exam recommendations:', error);
            examRecommendationsGrid.innerHTML = `
                <div class="col-12 text-center py-5">
                    <p class="text-danger">Failed to load exam recommendations. Please try again later.</p>
                </div>
            `;
        }
    }

    // Event listener for year selector change
    examYearSelector.addEventListener('change', function() {
        const selectedYear = this.value;
        fetchAndDisplayYearlyExams(selectedYear);
    });

    // Initial load for the current year
    const currentYearForRecommendations = new Date().getFullYear();
    examYearSelector.value = currentYearForRecommendations; // Ensure the selector shows the current year
    fetchAndDisplayYearlyExams(currentYearForRecommendations);
});