document.addEventListener('DOMContentLoaded', () => {
    try {
        console.log('scholarship.js: Script started executing.');

        // Get elements for conditional display
        const filterSection = document.getElementById('scholarship-filter-section'); // Assuming an ID for the filter section
        const loginPrompt = document.getElementById('scholarship-login-prompt'); // Assuming an ID for a login prompt message
        const scholarshipCardsContainer = document.getElementById('scholarship-cards-container');

        // Check login status
        if (!window.isLoggedIn) {
            if (filterSection) {
                filterSection.style.display = 'none'; // Hide the filter section
            }
            if (loginPrompt) {
                loginPrompt.style.display = 'block'; // Show a login prompt
            }
            // Optional: If you want to only show a limited set of scholarships or redirect,
            // this is where you'd add that logic. For now, we'll just disable filters.
        } else {
            if (filterSection) {
                filterSection.style.display = 'block'; // Ensure filter section is visible for logged-in users
            }
            if (loginPrompt) {
                loginPrompt.style.display = 'none'; // Hide login prompt for logged-in users
            }
        }


        const scholarshipData = [
        {
            name: 'National Merit Scholarship',
            provider: 'Government',
            eligibility: '12th Pass, General/OBC/SC/ST/EWS',
            amount: '₹50,000',
            lastDate: '2025-12-31',
            education: ['12th', 'Undergraduate'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS'],
            income: ['Below 1 Lakh', '1-3 Lakh', '3-5 Lakh'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://www.nationalmerit.org/s/1758/start.aspx?gid=2&pgid=61' // Example URL
        },
        {
            name: 'Digital India Scholarship',
            provider: 'Government',
            eligibility: '10th/12th Pass, SC/ST',
            amount: '₹25,000',
            lastDate: '2026-01-15',
            education: ['10th', '12th'],
            category: ['SC', 'ST'],
            income: ['Below 1 Lakh'],
            gender: ['Male', 'Female'],
            url: 'https://digitalindia.gov.in/scholarships' // Example URL
        },
        {
            name: 'Young Leaders Fellowship',
            provider: 'Private',
            eligibility: 'Undergraduate, All Categories',
            amount: '₹1,00,000 + Mentorship',
            lastDate: '2025-11-30',
            education: ['Undergraduate'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS', 'Minority'],
            income: ['1-3 Lakh', '3-5 Lakh', 'Above 5 Lakh'],
            gender: ['Female', 'Other'],
            url: 'https://www.youngleaders.org/' // Example URL
        },
        {
            name: 'Tech Innovators Grant',
            provider: 'NGO',
            eligibility: 'Postgraduate, EWS/Minority',
            amount: '₹75,00',
            lastDate: '2026-02-28',
            education: ['Postgraduate'],
            category: ['EWS', 'Minority'],
            income: ['1-3 Lakh', '3-5 Lakh'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://www.techinnovatorsgrant.org/' // Example URL
        },
        {
            name: 'Future Women Leaders Scholarship',
            provider: 'Private',
            eligibility: '12th Pass, Female',
            amount: '₹60,000',
            lastDate: '2026-03-10',
            education: ['12th', 'Undergraduate'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS', 'Minority'],
            income: ['Below 1 Lakh', '1-3 Lakh', '3-5 Lakh', 'Above 5 Lakh'], // Up to 8 Lakhs
            gender: ['Female'],
            url: 'https://womenleaders.org/scholarships' // Example URL
        },
        {
            name: 'Rural Upliftment Scholarship',
            provider: 'Government',
            eligibility: '10th Pass, Below 1 Lakh Income',
            amount: '₹15,000',
            lastDate: '2025-12-20',
            education: ['10th', 'Diploma'],
            category: ['General', 'OBC', 'SC', 'ST'],
            income: ['Below 1 Lakh'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://ruralupliftment.gov.in/scholarships' // Example URL
        },
        {
            name: 'Inspire Scholarship for Higher Education (SHE)',
            provider: 'Department of Science & Technology, Govt. of India',
            eligibility: 'Top 1% in 12th Board Exams, pursuing Natural/Basic Sciences',
            amount: '₹80,000 per annum',
            lastDate: '2026-01-31',
            education: ['Undergraduate', 'Postgraduate'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS'],
            income: ['All'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://online-inspire.gov.in/' // Example URL
        },
        {
            name: 'Prime Minister’s Research Fellowship (PMRF)',
            provider: 'Ministry of Education, Govt. of India',
            eligibility: 'B.Tech/M.Tech/M.Sc/Integrated M.Tech/Integrated M.Sc. students from IITs/NITs/IISERs/IISc/Centrally funded IIITs',
            amount: '₹70,000 – ₹80,000 per month',
            lastDate: '2026-03-15',
            education: ['Postgraduate'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS'],
            income: ['All'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://www.pmrf.in/' // Example URL
        },
        {
            name: 'AICTE Pragati Scholarship for Girls',
            provider: 'AICTE',
            eligibility: 'Girl students pursuing Technical Diploma/Degree courses, Family income less than 8 Lakhs',
            amount: '₹50,000 per annum or tuition fees (whichever is less)',
            lastDate: '2026-02-20',
            education: ['Diploma', 'Undergraduate'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS', 'Minority'],
            income: ['Below 1 Lakh', '1-3 Lakh', '3-5 Lakh', 'Above 5 Lakh'], // Up to 8 Lakhs
            gender: ['Female'],
            url: 'https://www.aicte-india.org/schemes/students-development-schemes/pragati-scheme-girls' // Example URL
        },
        {
            name: 'State Bright Minds Scholarship',
            provider: 'State Government',
            eligibility: '10th/12th Pass, All Categories',
            amount: '₹30,000',
            lastDate: '2026-04-10',
            education: ['10th', '12th', 'Diploma'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS', 'Minority'],
            income: ['Below 1 Lakh', '1-3 Lakh'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://brightmindsscholarship.gov.in/'
        },
        {
            name: 'Corporate Social Responsibility Grant',
            provider: 'Tech Solutions Inc.',
            eligibility: 'Undergraduate, EWS',
            amount: '₹85,000 + Internship',
            lastDate: '2026-05-01',
            education: ['Undergraduate'],
            category: ['EWS'],
            income: ['1-3 Lakh', '3-5 Lakh'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://techsolutions.com/csr-grant'
        },
        {
            name: 'Global Scholars Program',
            provider: 'International Foundation',
            eligibility: 'Postgraduate, Exceptional Merit',
            amount: '$10,000 (USD) + Travel Grant',
            lastDate: '2026-06-15',
            education: ['Postgraduate'],
            category: ['General', 'OBC', 'SC', 'ST', 'EWS', 'Minority'],
            income: ['Above 5 Lakh'],
            gender: ['Male', 'Female', 'Other'],
            url: 'https://globalscholars.org/'
        }
    ];

    const container = document.getElementById('scholarship-cards-container');
    console.log('scholarship.js: container element found?', container);
    const filterBtn = document.getElementById('filter-btn');
    const noResultsMessage = document.getElementById('no-scholarships-message');

    function renderCards(scholarships) {
        console.log('scholarship.js: renderCards function called with', scholarships.length, 'scholarships.');
        container.innerHTML = '';
        if (scholarships.length === 0) {
            noResultsMessage.style.display = 'block';
        } else {
            noResultsMessage.style.display = 'none';
        }

        scholarships.forEach(s => {
            const card = `
                <div class="col-md-6 col-lg-4">
                    <div class="scholarship-card card h-100 shadow-sm border-0 rounded-4">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title fw-bold text-primary">${s.name}</h5>
                            <p class="card-subtitle mb-2 text-muted"><strong>Provider:</strong> ${s.provider}</p>
                            <p class="card-text"><strong>Eligibility:</strong> ${s.eligibility}</p>
                            <p class="card-text"><strong>Amount/Benefits:</strong> ${s.amount}</p>
                            <div class="mt-auto">
                                <p class="card-text last-date">
                                    <strong>Last Date:</strong> <span class="badge bg-danger">${s.lastDate}</span>
                                </p>
                                <a href="${s.url}" target="_blank" class="btn btn-sm btn-primary-blue">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            container.innerHTML += card;
        });
    }

    function filterScholarships() {
        if (!window.isLoggedIn) {
            // If not logged in, prevent filtering.
            // A message should already be displayed by the initial check.
            console.log('Filtering disabled: User not logged in.');
            return;
        }

        const education = document.getElementById('education-level').value;
        const category = document.getElementById('category').value;
        const income = document.getElementById('family-income').value;
        const gender = document.getElementById('gender').value;

        const filtered = scholarshipData.filter(s => {
            const educationMatch = !education || s.education.includes(education);
            const categoryMatch = !category || s.category.includes(category);
            const incomeMatch = !income || s.income.includes(income);
            const genderMatch = !gender || s.gender.includes(gender);
            return educationMatch && categoryMatch && incomeMatch && genderMatch;
        });

        renderCards(filtered);
    }

    // Initial render of all scholarships
    console.log('scholarship.js: Calling initial renderCards.');
    renderCards(scholarshipData);

    // Event listener for the filter button, only active if logged in
    if (filterBtn) {
        filterBtn.addEventListener('click', filterScholarships);
    }


    } catch (error) {
        console.error("Error in scholarship.js:", error);
    }
});
