<?php
// backend/php/student_smart_adviser_content.php
// This file contains only the content for the smart adviser section to be included in student_dashboard.php
?>
<style>
    .category-card:hover {
        background-color: #f8f9fa;
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
    }
    .category-view {
        background-color: #f0f8ff; /* AliceBlue */
        padding: 2rem;
        border-radius: 1rem;
        border: 1px solid #dee2e6;
    }
    .category-selection-wrapper {
        background-color: #fffaf0; /* FloralWhite */
        padding: 2rem;
        border-radius: 1rem;
    }
</style>
<div class="container my-5">
    <h1 class="text-center mb-4 smart-adviser-heading">Smart Study Adviser</h1>

    <!-- Category Selection -->
    <div class="category-selection-wrapper mb-5">
        <div id="categorySelection" class="row justify-content-center">
        <div class="col-md-5 mb-3">
            <div id="aiCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="https://img.icons8.com/color/96/artificial-intelligence.png" alt="AI Icon" class="mx-auto mb-3">
                <h3 class="card-title fw-bold">AI Tools</h3>
                <p class="text-muted">Discover powerful AI assistants for study.</p>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div id="websitesCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="https://img.icons8.com/color/96/web.png" alt="Websites Icon" class="mx-auto mb-3">
                <h3 class="card-title fw-bold">Useful Websites</h3>
                <p class="text-muted">Explore educational resources and platforms.</p>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div id="govExamCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="frontend/img/gov-exam-icon.png" alt="Gov Exam Icon" class="mx-auto mb-3">
                <h3 class="card-title fw-bold">Gov Exam Prep</h3>
                <p class="text-muted">Prepare for government competitive exams.</p>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div id="techInsightCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="frontend/img/ai-icon.png" alt="Tech Insight Icon" class="mx-auto mb-3"> <!-- Using a generic AI icon for now -->
                <h3 class="card-title fw-bold">Tech Insight Search</h3>
                <p class="text-muted">Explore details about programming languages & IT skills.</p>
            </div>
        </div>
        </div>
    </div>

    <!-- AI Tools View (initially hidden) -->
    <div id="aiToolsView" class="category-view" style="display: none;">
        <div class="row justify-content-center mb-4">
            <div class="col-md-8">
                <input type="text" id="aiSearchInput" class="form-control smart-adviser-search-bar" placeholder="Search AI tools (e.g., summarize, math, notes)..." aria-label="Search AI tools">
            </div>
        </div>
        <section id="aiToolsSection" class="mb-5">
            <h2 class="text-center mb-4 section-heading">AI Tools Recommendation</h2>
            <div id="aiToolsGrid" class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
                <!-- AI Tool Cards will be dynamically loaded here -->
            </div>
            <div id="noAiResults" class="text-center text-muted mt-4" style="display: none;">No AI tools found for your search.</div>
        </section>
        <div class="text-center">
            <button id="backToCategoriesBtnAi" class="btn btn-secondary mt-4">Back to Categories</button>
        </div>
    </div>

    <!-- Websites View (initially hidden) -->
    <div id="websitesView" class="category-view" style="display: none;">
        <div class="row justify-content-center mb-4">
            <div class="col-md-8">
                <input type="text" id="websitesSearchInput" class="form-control smart-adviser-search-bar" placeholder="Search websites (e.g., coding, aptitude, notes)..." aria-label="Search websites">
            </div>
        </div>
        <section id="websitesSection">
            <h2 class="text-center mb-4 section-heading">Useful Websites Recommendation</h2>
            <div id="websitesGrid" class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
                <!-- Website Cards will be dynamically loaded here -->
            </div>
            <div id="noWebsiteResults" class="text-center text-muted mt-4" style="display: none;">No websites found for your search.</div>
        </section>
        <div class="text-center">
            <button id="backToCategoriesBtnWebsites" class="btn btn-secondary mt-4">Back to Categories</button>
        </div>
    </div>
</div>

<script>
    const aiToolsData = [
        {
            name: "ChatGPT",
            logo: "https://img.icons8.com/color/48/chatgpt.png",
            description: "Advanced AI for summarization, writing, and brainstorming.",
            tasks: ["summarize", "make notes", "write", "brainstorm", "explain"],
            link: "https://chat.openai.com/"
        },
        {
            name: "Gemini",
            logo: "https://img.icons8.com/color/48/gemini.png",
            description: "Google's powerful AI model for text, images, and code.",
            tasks: ["summarize", "write", "code", "ideas", "brainstorm"],
            link: "https://gemini.google.com/"
        },
        {
            name: "Claude",
            logo: "https://img.icons8.com/color/48/claude.png",
            description: "Anthropic's helpful AI assistant for various tasks.",
            tasks: ["summarize", "write", "analyze", "assist"],
            link: "https://claude.ai/"
        },
        {
            name: "MathGPT",
            logo: "https://img.icons8.com/external-soft-fill-juicy-fish/60/external-math-back-to-school-soft-fill-soft-fill-juicy-fish.png",
            description: "AI-powered math problem solver and explainer.",
            tasks: ["solve math", "math homework", "equations", "calculus"],
            link: "https://mathgpt.com/"
        },
        {
            name: "Symbolab",
            logo: "https://img.icons8.com/color/48/symbolab.png",
            description: "Step-by-step math solver for algebra, calculus, and more.",
            tasks: ["solve math", "math homework", "steps", "algebra"],
            link: "https://www.symbolab.com/"
        },
        {
            name: "Wolfram Alpha",
            logo: "https://img.icons8.com/color/48/wolfram-alpha.png",
            description: "Computational knowledge engine for math, science, and facts.",
            tasks: ["solve math", "science facts", "data analysis", "calculus"],
            link: "https://www.wolframalpha.com/"
        },
        {
            name: "Notion AI",
            logo: "https://img.icons8.com/color/48/notion.png",
            description: "Integrated AI for note-taking, docs, and project management.",
            tasks: ["create notes", "organize notes", "docs", "project management"],
            link: "https://www.notion.so/product/ai"
        },
        {
            name: "Obsidian AI",
            logo: "https://img.icons8.com/color/48/obsidian.png",
            description: "AI for linking thoughts and building a personal knowledge base.",
            tasks: ["create notes", "knowledge base", "link notes", "organize ideas"],
            link: "https://obsidian.md/"
        },
        {
            name: "Quizizz AI",
            logo: "https://img.icons8.com/color/48/quizizz.png",
            description: "Generate engaging quizzes and lessons quickly.",
            tasks: ["generate quizzes", "create tests", "interactive lessons"],
            link: "https://quizizz.com/ai"
        },
        {
            name: "Kahoot AI",
            logo: "https://img.icons8.com/color/48/kahoot.png",
            description: "Make learning fun with AI-assisted game creation.",
            tasks: ["generate quizzes", "create games", "interactive learning"],
            link: "https://kahoot.com/ai"
        },
        {
            name: "Study Planner AI",
            logo: "https://img.icons8.com/external-flat-icons-maxicons/65/external-study-planner-online-education-kmg-design-flat-kmg-design.png",
            description: "Personalized study schedules and task management.",
            tasks: ["plan studies", "study schedule", "task management", "organize learning"],
            link: "https://studyplannera.ai/"
        },
        {
            name: "Grammarly",
            logo: "https://img.icons8.com/color/48/grammarly.png",
            description: "AI-powered writing assistant for grammar and style.",
            tasks: ["fix grammar", "proofread", "improve writing", "style check"],
            link: "https://www.grammarly.com/"
        },
        {
            name: "Perplexity AI",
            logo: "https://img.icons8.com/fluency/48/perplexity-ai.png",
            description: "A conversational search engine for research and citations.",
            tasks: ["research", "citations", "ask questions", "summarize"],
            link: "https://www.perplexity.ai/"
        },
        {
            name: "QuillBot",
            logo: "https://img.icons8.com/fluency/48/quill-with-ink.png",
            description: "AI-powered paraphrasing tool to rewrite and enhance sentences.",
            tasks: ["paraphrase", "summarize", "improve writing", "grammar check"],
            link: "https://quillbot.com/"
        },
        {
            name: "Consensus",
            logo: "https://img.icons8.com/fluency/48/test-passed.png",
            description: "AI search engine that extracts findings from scientific research.",
            tasks: ["research", "science facts", "find papers", "evidence"],
            link: "https://consensus.app/"
        },
        {
            name: "Elicit",
            logo: "https://img.icons8.com/fluency/48/search-in-cloud.png",
            description: "AI research assistant to automate literature review workflows.",
            tasks: ["research", "literature review", "find papers", "summarize papers"],
            link: "https://elicit.com/"
        },
        {
            name: "Desmos",
            logo: "https://img.icons8.com/color/48/desmos.png",
            description: "An advanced graphing calculator as a web application.",
            tasks: ["graphing", "math", "calculus", "visualize functions"],
            link: "https://www.desmos.com/calculator"
        }
    ];

    const websitesData = [
        {
            name: "w3schools",
            logo: "https://img.icons8.com/color/48/w3c.png",
            description: "Tutorials for web development (HTML, CSS, JavaScript).",
            tasks: ["learn coding", "web development", "html", "css", "javascript"],
            link: "https://www.w3schools.com/"
        },
        {
            name: "GeeksForGeeks",
            logo: "https://img.icons8.com/color/48/geeksforgeeks.png",
            description: "Computer science portal for programming, algorithms, data structures.",
            tasks: ["learn coding", "programming", "algorithms", "data structures", "interview prep"],
            link: "https://www.geeksforgeeks.org/"
        },
        {
            name: "FreeCodeCamp",
            logo: "https://img.icons8.com/external-tal-revivo-color-tal-revivo/48/external-freecodecamp-a-nonprofit-organization-that-consists-of-an-interactive-learning-web-platform-logo-color-tal-revivo.png",
            description: "Learn to code for free with interactive courses and certifications.",
            tasks: ["learn coding", "web development", "programming", "certifications"],
            link: "https://www.freecodecamp.org/"
        },
        {
            name: "IndiaBIX",
            logo: "https://img.icons8.com/color/48/indibix.png",
            description: "Online tests for aptitude, reasoning, and general knowledge.",
            tasks: ["learn aptitude", "aptitude test", "reasoning", "general knowledge"],
            link: "https://www.indiabix.com/"
        },
        {
            name: "Khan Academy",
            logo: "https://img.icons8.com/color/48/khan-academy.png",
            description: "Free courses in math, science, art, computer programming, economics, physics, chemistry, biology, medicine, finance, history, and more.",
            tasks: ["learn subjects", "math", "science", "history", "economics"],
            link: "https://www.khanacademy.org/"
        },
        {
            name: "Coursera",
            logo: "https://img.icons8.com/color/48/coursera.png",
            description: "Online courses, specializations, and degrees from top universities.",
            tasks: ["learn subjects", "online courses", "degrees", "university"],
            link: "https://www.coursera.org/"
        },
        {
            name: "StudyDrive",
            logo: "https://img.icons8.com/external-kmg-design-flat-kmg-design/64/external-study-online-education-kmg-design-flat-kmg-design.png",
            description: "Community-driven platform for study notes and summaries.",
            tasks: ["find notes", "study notes", "summaries", "community"],
            link: "https://www.studydrive.com/"
        },
        {
            name: "Byju's",
            logo: "https://img.icons8.com/color/48/byjus.png",
            description: "Learning app for school students with video lessons and practice.",
            tasks: ["find notes", "video lessons", "school", "practice"],
            link: "https://byjus.com/"
        },
        {
            name: "YouTube Edu",
            logo: "https://img.icons8.com/color/48/youtube-play.png",
            description: "Educational content and channels from various creators.",
            tasks: ["find notes", "educational videos", "learn anything", "tutorials"],
            link: "https://www.youtube.com/education"
        },
        {
            name: "Unacademy",
            logo: "https://img.icons8.com/color/48/unacademy.png",
            description: "India's largest learning platform for exam preparation.",
            tasks: ["exam preparation", "competitive exams", "test prep", "indian exams"],
            link: "https://unacademy.com/"
        },
        {
            name: "Testbook",
            logo: "https://img.icons8.com/color/48/testbook.png",
            description: "Online test series and exam preparation platform.",
            tasks: ["exam preparation", "online tests", "mock tests", "govt jobs"],
            link: "https://testbook.com/"
        },
        {
            name: "Naukri",
            logo: "https://img.icons8.com/color/48/naukri-com.png",
            description: "Job portal for career research, job search, and resume building.",
            tasks: ["career research", "job search", "resume", "career guidance"],
            link: "https://www.naukri.com/"
        },
        {
            name: "LinkedIn Learning",
            logo: "https://img.icons8.com/color/48/linkedin-learning.png",
            description: "Online courses for business, creative, and tech skills.",
            tasks: ["career research", "skills development", "online courses", "professional growth"],
            link: "https://www.linkedin.com/learning/"
        },
        {
            name: "edX",
            logo: "https://img.icons8.com/color/48/edx.png",
            description: "Access 2000+ free online courses from 140 institutions.",
            tasks: ["learn subjects", "online courses", "university", "certifications"],
            link: "https://www.edx.org/"
        },
        {
            name: "MIT OpenCourseWare",
            logo: "https://img.icons8.com/color/48/mit.png",
            description: "Free access to course materials for almost all MIT courses.",
            tasks: ["learn subjects", "mit courses", "engineering", "science"],
            link: "https://ocw.mit.edu/"
        },
        {
            name: "Stack Overflow",
            logo: "https://img.icons8.com/color/48/stackoverflow.png",
            description: "The largest online community for programmers to learn and share knowledge.",
            tasks: ["learn coding", "programming help", "q&a", "code"],
            link: "https://stackoverflow.com/"
        },
        {
            name: "Duolingo",
            logo: "https://img.icons8.com/color/48/duolingo-logo.png",
            description: "Learn a new language for free with fun, bite-sized lessons.",
            tasks: ["learn language", "language", "french", "spanish", "german"],
            link: "https://www.duolingo.com/"
        },
        {
            name: "Project Gutenberg",
            logo: "https://img.icons8.com/color/48/gutenberg.png",
            description: "A library of over 60,000 free eBooks, with a focus on older works.",
            tasks: ["find books", "ebooks", "literature", "reading"],
            link: "https://www.gutenberg.org/"
        },
        {
            name: "JSTOR",
            logo: "https://img.icons8.com/color/48/books.png",
            description: "A digital library of academic journals, books, and primary sources.",
            tasks: ["research", "find papers", "academic articles", "journals"],
            link: "https://www.jstor.org/"
        },
        {
            name: "Google Scholar",
            logo: "https://img.icons8.com/color/48/google-scholar.png",
            description: "Search for scholarly literature across many disciplines and sources.",
            tasks: ["research", "find papers", "citations", "academic search"],
            link: "https://scholar.google.com/"
        },
        {
            name: "TED-Ed",
            logo: "https://img.icons8.com/color/48/ted.png",
            description: "A library of original animated videos and a platform for teachers to create their own interactive lessons.",
            tasks: ["learn subjects", "educational videos", "lessons", "animations"],
            link: "https://ed.ted.com/"
        },
        {
            name: "Codecademy",
            logo: "https://img.icons8.com/color/48/codecademy.png",
            description: "An online interactive platform that offers free coding classes in 12 different programming languages.",
            tasks: ["learn coding", "programming", "web development", "data science"],
            link: "https://www.codecademy.com/"
        },
        {
            name: "Brilliant.org",
            logo: "https://img.icons8.com/color/48/idea.png",
            description: "Build quantitative skills in math, science, and computer science with fun and challenging interactive explorations.",
            tasks: ["learn math", "learn science", "problem solving", "interactive learning"],
            link: "https://brilliant.org/"
        }
    ];

    function createCard(item, isTool) {
        return `
            <div class="col">
                <div class="card h-100 shadow-sm border-0 rounded-4">
                    <div class="card-body text-center p-4">
                        <img src="${item.logo}" alt="${item.name} Logo" class="feature-icon mb-3">
                        <h5 class="card-title fw-bold">${item.name}</h5>
                        <p class="text-muted card-description">${item.description}</p>
                        <a href="${item.link}" target="_blank" class="btn ${isTool ? 'btn-primary-green' : 'btn-primary-blue'} btn-sm rounded-pill mt-3">
                            ${isTool ? 'Try Now' : 'Open Website'}
                        </a>
                    </div>
                </div>
            </div>
        `;
    }

    function renderAiCards(aiTools) {
        const aiToolsGrid = document.getElementById('aiToolsGrid');
        const noAiResults = document.getElementById('noAiResults');

        aiToolsGrid.innerHTML = '';
        if (aiTools.length > 0) {
            aiTools.forEach(tool => aiToolsGrid.innerHTML += createCard(tool, true));
            noAiResults.style.display = 'none';
        } else {
            noAiResults.style.display = 'block';
        }
    }

    function renderWebsiteCards(websites) {
        const websitesGrid = document.getElementById('websitesGrid');
        const noWebsiteResults = document.getElementById('noWebsiteResults');

        websitesGrid.innerHTML = '';
        if (websites.length > 0) {
            websites.forEach(website => websitesGrid.innerHTML += createCard(website, false));
            noWebsiteResults.style.display = 'none';
        } else {
            noWebsiteResults.style.display = 'block';
        }
    }

    function filterRecommendations(query, category) {
        const lowerCaseQuery = query.toLowerCase();

        if (category === 'ai') {
            const filteredAiTools = aiToolsData.filter(tool =>
                tool.name.toLowerCase().includes(lowerCaseQuery) ||
                tool.description.toLowerCase().includes(lowerCaseQuery) ||
                tool.tasks.some(task => lowerCaseQuery.includes(task))
            );
            renderAiCards(filteredAiTools);
        } else if (category === 'websites') {
            const filteredWebsites = websitesData.filter(website =>
                website.name.toLowerCase().includes(lowerCaseQuery) ||
                website.description.toLowerCase().includes(lowerCaseQuery) ||
                website.tasks.some(task => lowerCaseQuery.includes(task))
            );
            renderWebsiteCards(filteredWebsites);
        }
    }

    function showCategorySelection() {
        document.getElementById('categorySelection').style.display = 'flex'; // Show flex for horizontal cards
        document.getElementById('aiToolsView').style.display = 'none';
        document.getElementById('websitesView').style.display = 'none';
        // Clear search inputs when returning to categories
        document.getElementById('aiSearchInput').value = '';
        document.getElementById('websitesSearchInput').value = '';
    }

    function showCategoryView(category) {
        document.getElementById('categorySelection').style.display = 'none';
        if (category === 'ai') {
            document.getElementById('aiToolsView').style.display = 'block';
            document.getElementById('websitesView').style.display = 'none';
            renderAiCards(aiToolsData); // Show all AI tools by default
            document.getElementById('aiSearchInput').focus(); // Focus search bar
        } else if (category === 'websites') {
            document.getElementById('aiToolsView').style.display = 'none';
            document.getElementById('websitesView').style.display = 'block';
            renderWebsiteCards(websitesData); // Show all websites by default
            document.getElementById('websitesSearchInput').focus(); // Focus search bar
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        showCategorySelection(); // Start with category selection

        document.getElementById('aiCategoryCard').addEventListener('click', () => showCategoryView('ai'));
        document.getElementById('websitesCategoryCard').addEventListener('click', () => showCategoryView('websites'));
        document.getElementById('govExamCategoryCard').addEventListener('click', () => {
            window.location.href = 'government_exam_prep.php';
        });
        document.getElementById('techInsightCategoryCard').addEventListener('click', () => {
            window.location.href = 'skill_insight_search.php';
        });

        document.getElementById('backToCategoriesBtnAi').addEventListener('click', showCategorySelection);
        document.getElementById('backToCategoriesBtnWebsites').addEventListener('click', showCategorySelection);

        document.getElementById('aiSearchInput').addEventListener('input', (event) => {
            filterRecommendations(event.target.value, 'ai');
        });

        document.getElementById('websitesSearchInput').addEventListener('input', (event) => {
            filterRecommendations(event.target.value, 'websites');
        });
    });
</script>
