// skill_insight.js

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('skill-search-input');
    const suggestionsContainer = document.getElementById('suggestions-container');
    const resultsContainer = document.getElementById('skill-insight-results');
    const defaultCardsContainer = document.getElementById('default-skill-cards');
    const noResultsMessage = resultsContainer.querySelector('.no-results-message');
    let skillData = {}; // Will store the fetched JSON data

    const defaultSkills = [
        'python', 'java', 'ai', 'ml', 'web development', 'react', 'cloud', 'cybersecurity',
        'node.js', 'devops', 'data science', 'android / flutter', 'blockchain', 'sql', 'big data',
        'ui/ux', 'typescript', 'git', 'docker', 'kubernetes', 'aws', 'azure', 'google cloud',
        'tableau', 'power bi', 'salesforce', 'r', 'kotlin', 'swift', 'go'
    ];

    // Function to fetch skill data
    async function fetchSkillData() {
        try {
            const response = await fetch(SKILL_INSIGHTS_URL); // Adjust path if necessary
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            skillData = await response.json();
            renderDefaultCards();
        } catch (error) {
            console.error('Error fetching skill data:', error);
            resultsContainer.innerHTML = '<p class="no-results-message">Error loading skill data. Please try again later.</p>';
            noResultsMessage.style.display = 'block';
        }
    }

    // Function to render the default skill cards
    function renderDefaultCards() {
        const grid = defaultCardsContainer.querySelector('.skill-cards-grid');
        grid.innerHTML = ''; // Clear existing cards

        defaultSkills.forEach(key => {
            const skill = skillData[key];
            if (skill) {
                const card = document.createElement('div');
                card.className = 'skill-card';
                card.dataset.keyword = key;
                card.innerHTML = `
                    <h5 class="skill-card-title">${skill.skill_name}</h5>
                    <p class="skill-card-description">${skill.used_in.slice(0, 2).join(', ')}...</p>
                `;
                grid.appendChild(card);
            }
        });
    }
    
    // Function to render skill card
    function renderSkillCard(skill) {
        if (!skill) {
            noResultsMessage.style.display = 'block';
            resultsContainer.innerHTML = '<p class="no-results-message">No results found. Please try another skill.</p>';
            defaultCardsContainer.style.display = 'none';
            return;
        }

        defaultCardsContainer.style.display = 'none';
        noResultsMessage.style.display = 'none';
        const cardHtml = `
            <div class="insight-card">
                <h3 class="card-title"><i class="fas fa-code"></i> ${skill.skill_name}</h3>
                <div class="card-item"><strong><i class="fas fa-chart-line"></i> Importance:</strong> ${skill.importance}</div>
                <div class="card-item"><strong><i class="fas fa-building"></i> Industry Demand:</strong> ${skill.industry_demand}</div>
                <div class="card-item"><strong><i class="fas fa-rocket"></i> Future Growth:</strong> ${skill.future_growth}</div>
                <div class="card-item"><strong><i class="fas fa-cogs"></i> Difficulty:</strong> ${skill.difficulty}</div>
                <div class="card-item"><strong><i class="fas fa-tag"></i> Used In:</strong>
                    <div class="tag-list">
                        ${skill.used_in.map(item => `<span class="tag">${item}</span>`).join('')}
                    </div>
                </div>
                <div class="card-item"><strong><i class="fas fa-user-tie"></i> Common Job Roles:</strong>
                    <div class="tag-list">
                        ${skill.job_roles.map(item => `<span class="tag">${item}</span>`).join('')}
                    </div>
                </div>
                <div class="card-item"><strong><i class="fas fa-money-bill-wave"></i> Salary Range (Approx):</strong> ${skill.salary_range}</div>
                <div class="card-item"><strong><i class="fas fa-book-open"></i> Learning Roadmap:</strong>
                    <ol>
                        ${skill.learning_roadmap.map(item => `<li>${item}</li>`).join('')}
                    </ol>
                </div>
                <div class="card-item"><strong><i class="fas fa-globe"></i> Recommended Websites:</strong>
                    <div class="website-card-container">
                        ${skill.recommended_websites.map(site => `<a href="${getWebsiteUrl(site)}" target="_blank" class="website-card"><i class="fas fa-external-link-alt"></i> ${site}</a>`).join('')}
                    </div>
                </div>
                <div class="card-item"><strong><i class="fas fa-brain"></i> Recommended AI Tools:</strong>
                    <div class="ai-tool-card-container">
                        ${skill.recommended_ai_tools.map(tool => `<span class="ai-tool-card"><i class="fas fa-robot"></i> ${tool}</span>`).join('')}
                    </div>
                </div>
            </div>
        `;
        resultsContainer.innerHTML = cardHtml;
        resultsContainer.style.display = 'flex';
    }

    // Helper to get URL for recommended websites
    function getWebsiteUrl(siteName) {
        const urls = {
            "GeeksforGeeks": "https://www.geeksforgeeks.org/",
            "W3Schools": "https://www.w3schools.com/",
            "FreeCodeCamp": "https://www.freecodecamp.org/",
            "MDN Web Docs": "https://developer.mozilla.org/en-US/",
            "Kaggle": "https://www.kaggle.com/",
            "Coursera": "https://www.coursera.org/",
            "Udemy": "https://www.udemy.com/",
            "YouTube channels": "https://www.youtube.com/", // General link
            "Real Python": "https://realpython.com/",
            "PyNative": "https://pynative.com/",
            "Oracle Java Docs": "https://docs.oracle.com/en/java/",
            "TutorialsPoint": "https://www.tutorialspoint.com/",
            "Baeldung": "https://www.baeldung.com/",
            "edX": "https://www.edx.org/",
            "Towards Data Science": "https://towardsdatascience.com/",
            "Google AI Blog": "https://ai.googleblog.com/",
            "Scikit-learn Docs": "https://scikit-learn.org/",
            "TensorFlow Docs": "https://www.tensorflow.org/docs",
            "PyTorch Docs": "https://pytorch.org/docs/stable/index.html",
            "Cybrary": "https://www.cybrary.it/",
            "TryHackMe": "https://tryhackme.com/",
            "Hack The Box": "https://www.hackthebox.com/",
            "OWASP": "https://owasp.org/",
            "SANS Institute": "https://www.sans.org/",
            "AWS Docs": "https://docs.aws.amazon.com/",
            "Azure Docs": "https://docs.microsoft.com/en-us/azure/",
            "GCP Docs": "https://cloud.google.com/docs",
            "Cloud Academy": "https://cloudacademy.com/",
            "React Official Docs": "https://react.dev/docs/getting-started",
            "Egghead.io": "https://egghead.io/",
            "Wes Bos Courses": "https://wesbos.com/courses",
            "Node.js Official Docs": "https://nodejs.org/en/docs",
            "Express.js Docs": "https://expressjs.com/",
            "The Net Ninja": "https://www.youtube.com/c/TheNetNinja",
            "DevOps Institute": "https://devopsinstitute.com/",
            "The Odin Project": "https://www.theodinproject.com/",
            "Codecademy": "https://www.codecademy.com/",
            "Android Developers Official Docs": "https://developer.android.com/docs",
            "Flutter Official Docs": "https://docs.flutter.dev/",
            "Ray Wenderlich": "https://www.raywenderlich.com/",
            "Ethereum Docs": "https://ethereum.org/en/developers/docs/",
            "Solidity Docs": "https://docs.soliditylang.org/en/latest/",
            "Blockchain Council": "https://www.blockchain-council.org/",
            "CoinMarketCap Learn": "https://coinmarketcap.com/learn/",
            "SQLZoo": "https://sqlzoo.net/",
            "Khan Academy": "https://www.khanacademy.org/computing/computer-programming/sql",
            "Mode Analytics": "https://mode.com/sql-tutorial/",
            "Apache Hadoop Docs": "https://hadoop.apache.org/docs/",
            "Apache Spark Docs": "https://spark.apache.org/docs/",
            "Cloudera Blog": "https://www.cloudera.com/blogs/blog.html",
            "Databricks Blog": "https://databricks.com/blog",
            "Nielsen Norman Group": "https://www.nngroup.com/",
            "Smashing Magazine": "https://www.smashingmagazine.com/",
            "UX Design.cc": "https://uxdesign.cc/",
            "Dribbble": "https://dribbble.com/",
            "Behance": "https://www.behance.net/",
            "TypeScript Official Docs": "https://www.typescriptlang.org/docs/",
            "Ultimate TypeScript Course (YouTube)": "https://www.youtube.com/playlist?list=PLDyQoY0gQnBpg0m \"Ultimate TypeScript Course\"",
            "Git Official Docs": "https://git-scm.com/doc",
            "GitHub Learning Lab": "https://lab.github.com/",
            "Atlassian Git Tutorial": "https://www.atlassian.com/git/tutorials",
            "Docker Official Docs": "https://docs.docker.com/",
            "KodeKloud": "https://kodekloud.com/",
            "DigitalOcean Tutorials": "https://www.digitalocean.com/community/tutorials",
            "Kubernetes Official Docs": "https://kubernetes.io/docs/home/",
            "CNCF Learning Paths": "https://training.cncf.io/",
            "AWS Training & Certification": "https://aws.amazon.com/training/",
            "A Cloud Guru": "https://acloudguru.com/",
            "Microsoft Learn": "https://learn.microsoft.com/",
            "Pluralsight": "https://www.pluralsight.com/",
            "Google Cloud Skills Boost": "https://cloud.google.com/skills/learn/cloud-engineer",
            "Tableau Official Docs": "https://help.tableau.com/current/pro/desktop/en-us/default.htm",
            "Tableau Public": "https://public.tableau.com/",
            "Microsoft Power BI Docs": "https://docs.microsoft.com/en-us/power-bi/",
            "Gears of Biz": "https://gearsofbiz.com/",
            "Salesforce Trailhead": "https://trailhead.salesforce.com/",
            "Salesforce Developer Docs": "https://developer.salesforce.com/docs",
            "R-project Official Site": "https://www.r-project.org/",
            "DataCamp": "https://www.datacamp.com/",
            "RStudio Education": "https://education.rstudio.com/",
            "Kotlin Official Docs": "https://kotlinlang.org/docs/home.html",
            "Swift Official Docs": "https://www.swift.org/documentation/",
            "Apple Developer Docs": "https://developer.apple.com/documentation/",
            "Hacking with Swift": "https://www.hackingwithswift.com/",
            "Go Official Docs": "https://go.dev/doc/",
            "Go by Example": "https://gobyexample.com/"
        };
        return urls[siteName] || '#'; // Return '#' if no specific URL is found
    }

    // Event listener for default skill card clicks
    defaultCardsContainer.addEventListener('click', (event) => {
        const card = event.target.closest('.skill-card');
        if (card && card.dataset.keyword) {
            const keyword = card.dataset.keyword;
            const skill = skillData[keyword];
            if (skill) {
                searchInput.value = skill.skill_name;
                renderSkillCard(skill);
            }
        }
    });

    // Event listener for search input
    searchInput.addEventListener('input', () => {
        const query = searchInput.value.toLowerCase().trim();
        suggestionsContainer.innerHTML = '';
        suggestionsContainer.classList.remove('active');

        if (query.length === 0) {
            resultsContainer.innerHTML = '';
            resultsContainer.style.display = 'none';
            defaultCardsContainer.style.display = 'block';
            noResultsMessage.style.display = 'none';
            return;
        }

        defaultCardsContainer.style.display = 'none';
        const matches = Object.keys(skillData).filter(key => key.includes(query));

        if (matches.length > 0) {
            matches.forEach(match => {
                const suggestionItem = document.createElement('div');
                suggestionItem.classList.add('suggestion-item');
                suggestionItem.textContent = skillData[match].skill_name;
                suggestionItem.addEventListener('click', () => {
                    searchInput.value = skillData[match].skill_name;
                    suggestionsContainer.classList.remove('active');
                    renderSkillCard(skillData[match.toLowerCase()]);
                });
                suggestionsContainer.appendChild(suggestionItem);
            });
            suggestionsContainer.classList.add('active');
        } else {
            resultsContainer.innerHTML = '';
            noResultsMessage.style.display = 'none';
        }
    });

    // Handle selection from suggestions or direct search
    searchInput.addEventListener('keypress', (event) => {
        if (event.key === 'Enter') {
            const exactMatchKey = searchInput.value.toLowerCase();
            if (skillData[exactMatchKey]) {
                renderSkillCard(skillData[exactMatchKey]);
                suggestionsContainer.classList.remove('active');
            } else {
                resultsContainer.innerHTML = '';
                noResultsMessage.style.display = 'block';
                defaultCardsContainer.style.display = 'none';
            }
        }
    });

    // Hide suggestions when clicking outside
    document.addEventListener('click', (event) => {
        if (!searchInput.contains(event.target) && !suggestionsContainer.contains(event.target)) {
            suggestionsContainer.classList.remove('active');
        }
    });

    // Initial fetch of skill data
    fetchSkillData();
});
