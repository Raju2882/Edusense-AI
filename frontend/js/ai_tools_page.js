const aiToolsData = [
    {
        name: "ChatGPT",
        logo: "https://img.icons8.com/color/48/chatgpt.png",
        description: "Advanced AI for summarization, writing, and brainstorming.",
        tasks: ["summarize", "make notes", "write", "brainstorm", "explain"],
        link: "https://chat.openai.com/",
        category: "Productivity AI"
    },
    {
        name: "Gemini",
        logo: "https://img.icons8.com/color/48/gemini.png",
        description: "Google's powerful AI model for text, images, and code. Great for coding tasks.",
        tasks: ["summarize", "write", "code", "ideas", "brainstorm", "coding"],
        link: "https://gemini.google.com/",
        category: "Coding AI"
    },
    {
        name: "Claude",
        logo: "https://img.icons8.com/color/48/claude.png",
        description: "Anthropic's helpful AI assistant for various tasks.",
        tasks: ["summarize", "write", "analyze", "assist"],
        link: "https://claude.ai/",
        category: "Productivity AI"
    },
    {
        name: "MathGPT",
        logo: "https://img.icons8.com/external-soft-fill-juicy-fish/60/external-math-back-to-school-soft-fill-soft-fill-juicy-fish.png",
        description: "AI-powered math problem solver and explainer.",
        tasks: ["solve math", "math homework", "equations", "calculus"],
        link: "https://mathgpt.com/",
        category: "Doubt Solving AI"
    },
    {
        name: "Symbolab",
        logo: "https://img.icons8.com/color/48/symbolab.png",
        description: "Step-by-step math solver for algebra, calculus, and more.",
        tasks: ["solve math", "math homework", "steps", "algebra"],
        link: "https://www.symbolab.com/",
        category: "Doubt Solving AI"
    },
    {
        name: "Wolfram Alpha",
        logo: "https://img.icons8.com/color/48/wolfram-alpha.png",
        description: "Computational knowledge engine for math, science, and facts.",
        tasks: ["solve math", "science facts", "data analysis", "calculus"],
        link: "https://www.wolframalpha.com/",
        category: "Doubt Solving AI"
    },
    {
        name: "Notion AI",
        logo: "https://img.icons8.com/color/48/notion.png",
        description: "Integrated AI for note-taking, docs, and project management.",
        tasks: ["create notes", "organize notes", "docs", "project management"],
        link: "https://www.notion.so/product/ai",
        category: "Productivity AI"
    },
    {
        name: "Obsidian AI",
        logo: "https://img.icons8.com/color/48/obsidian.png",
        description: "AI for linking thoughts and building a personal knowledge base.",
        tasks: ["create notes", "knowledge base", "link notes", "organize ideas"],
        link: "https://obsidian.md/",
        category: "Productivity AI"
    },
    {
        name: "Quizizz AI",
        logo: "https://img.icons8.com/color/48/quizizz.png",
        description: "Generate engaging quizzes and lessons quickly.",
        tasks: ["generate quizzes", "create tests", "interactive lessons"],
        link: "https://quizizz.com/ai",
        category: "Presentation AI"
    },
    {
        name: "Kahoot AI",
        logo: "https://img.icons8.com/color/48/kahoot.png",
        description: "Make learning fun with AI-assisted game creation.",
        tasks: ["generate quizzes", "create games", "interactive learning"],
        link: "https://kahoot.com/ai",
        category: "Presentation AI"
    },
    {
        name: "Study Planner AI",
        logo: "https://img.icons8.com/external-flat-icons-maxicons/65/external-study-planner-online-education-flat-flat-icons-maxicons.png",
        description: "Personalized study schedules and task management.",
        tasks: ["plan studies", "study schedule", "task management", "organize learning"],
        link: "https://studyplannera.ai/",
        category: "Productivity AI"
    },
    {
        name: "Grammarly",
        logo: "https://img.icons8.com/color/48/grammarly.png",
        description: "AI-powered writing assistant for grammar and style.",
        tasks: ["fix grammar", "proofread", "improve writing", "style check"],
        link: "https://www.grammarly.com/",
        category: "Productivity AI"
    },
    {
        name: "GitHub Copilot",
        logo: "https://img.icons8.com/color/48/github-copilot.png",
        description: "AI pair programmer that suggests completions and entire functions in real-time.",
        tasks: ["code completion", "bug fixing", "code generation", "programming assistant"],
        link: "https://github.com/features/copilot/",
        category: "Coding AI"
    },
    {
        name: "Tabnine",
        logo: "https://img.icons8.com/color/48/tabnine.png",
        description: "AI code completion tool that makes you a better, more efficient developer.",
        tasks: ["code completion", "code generation", "productivity", "programming"],
        link: "https://www.tabnine.com/",
        category: "Coding AI"
    },
    {
        name: "Elicit",
        logo: "https://img.icons8.com/external-outline-colour-kristina-kozyreva/64/external-Elicit-digital-nomad-outline-colour-kristina-kozyreva.png",
        description: "AI Research Assistant: Automate parts of your research workflow.",
        tasks: ["research papers", "summarize studies", "literature review"],
        link: "https://elicit.org/",
        category: "Research AI"
    },
    {
        name: "Consensus",
        logo: "https://img.icons8.com/external-vitaliy-gorbachev-flat-vitaly-gorbachev/58/external-consensus-cryptocurrency-vitaliy-gorbachev-flat-vitaly-gorbachev.png",
        description: "AI Search Engine for research papers.",
        tasks: ["find research", "scientific papers", "evidence-based answers"],
        link: "https://consensus.app/",
        category: "Research AI"
    },
    {
        name: "Beautiful.ai",
        logo: "https://img.icons8.com/color/48/beautiful-ai.png",
        description: "AI-powered presentation maker that designs for you.",
        tasks: ["create presentations", "design slides", "pitch decks"],
        link: "https://www.beautiful.ai/",
        category: "Presentation AI"
    },
    {
        name: "Gamma",
        logo: "https://img.icons8.com/external-soft-fill-juicy-fish/60/external-gamma-back-to-school-soft-fill-soft-fill-juicy-fish.png",
        description: "AI presentation maker that creates stunning docs, decks, and webpages.",
        tasks: ["create presentations", "generate documents", "web pages"],
        link: "https://gamma.app/",
        category: "Presentation AI"
    },
    {
        name: "Midjourney",
        logo: "https://img.icons8.com/color/48/midjourney.png",
        description: "AI art generator that creates images from text prompts.",
        tasks: ["generate images", "ai art", "design visuals"],
        link: "https://www.midjourney.com/",
        category: "Design AI"
    },
    {
        name: "DALL-E 3",
        logo: "https://img.icons8.com/color/48/dalle.png",
        description: "Generates realistic images and art from a text description.",
        tasks: ["generate images", "ai art", "image creation"],
        link: "https://openai.com/dall-e-3",
        category: "Design AI"
    },
    {
        name: "Duolingo",
        logo: "https://img.icons8.com/color/48/duolingo.png",
        description: "Learn a new language with AI-powered lessons.",
        tasks: ["learn languages", "language practice", "education"],
        link: "https://www.duolingo.com/",
        category: "Learning AI"
    },
    {
        name: "Khanmigo (Khan Academy)",
        logo: "https://img.icons8.com/color/48/khan-academy.png",
        description: "AI-powered tutor and teaching assistant from Khan Academy.",
        tasks: ["personalized learning", "study help", "education"],
        link: "https://www.khanacademy.org/khanmigo",
        category: "Learning AI"
    }
];

const aiCategoryIcons = {
    "Productivity AI": "https://img.icons8.com/color/48/productivity.png",
    "Coding AI": "https://img.icons8.com/color/48/code.png",
    "Doubt Solving AI": "https://img.icons8.com/color/48/question-mark.png",
    "Learning AI": "https://img.icons8.com/color/48/learning.png",
    "Presentation AI": "https://img.icons8.com/color/48/presentation.png",
    "Research AI": "https://img.icons8.com/color/48/research.png",
    "Design AI": "https://img.icons8.com/color/48/design.png",
    "Other AI": "https://img.icons8.com/color/48/idea--v1.png" // Placeholder for other categories
};

let currentCategory = null; // To keep track of the currently selected category

function createToolCard(tool) {
    return `
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card ai-tool-card h-100 text-center p-4">
                <h5 class="card-title text-dark">${tool.name}</h5>
                <p class="card-text text-muted">${tool.description}</p>
                <a href="${tool.link}" target="_blank" class="btn btn-outline-primary rounded-pill mt-2">Try Now</a>
            </div>
        </div>
    `;
}

function renderAiTools(toolsToRender) {
    const aiToolsDisplayArea = document.getElementById('aiToolsDisplayArea');
    const noAiResults = document.getElementById('noAiResults');

    // Clear previous content but keep the search bar above
    aiToolsDisplayArea.innerHTML = ''; 

    if (toolsToRender.length === 0) {
        noAiResults.style.display = 'block';
        return;
    } else {
        noAiResults.style.display = 'none';
    }

    const toolsGrid = document.createElement('div');
    toolsGrid.className = 'row';

    toolsToRender.forEach(tool => {
        toolsGrid.innerHTML += createToolCard(tool);
    });
    aiToolsDisplayArea.appendChild(toolsGrid);
}

function filterAndRenderTools(query = '', category = null) {
    const lowerCaseQuery = query.toLowerCase();
    let filteredTools = aiToolsData;

    if (category && category !== "All Categories") {
        filteredTools = filteredTools.filter(tool => tool.category === category);
    }

    if (query) {
        filteredTools = filteredTools.filter(tool =>
            tool.name.toLowerCase().includes(lowerCaseQuery) ||
            tool.description.toLowerCase().includes(lowerCaseQuery) ||
            (tool.tasks && tool.tasks.some(task => lowerCaseQuery.includes(task))) ||
            (tool.category && tool.category.toLowerCase().includes(lowerCaseQuery))
        );
    }
    renderAiTools(filteredTools);
}


function renderCategoriesSidebar() {
    const aiCategoryList = document.getElementById('aiCategoryList');
    aiCategoryList.innerHTML = ''; // Clear previous categories

    const categories = ["All Categories", ...new Set(aiToolsData.map(tool => tool.category))];

    categories.forEach(category => {
        const listItem = document.createElement('li');
        listItem.className = 'list-group-item';
        listItem.innerHTML = `
            <a href="#" class="d-flex align-items-center category-link" data-category="${category}">
                ${aiCategoryIcons[category] ? `<img src="${aiCategoryIcons[category]}" alt="${category} Icon" class="category-icon me-2">` : '<i class="bi bi-robot me-2"></i>'}
                ${category}
            </a>
        `;
        aiCategoryList.appendChild(listItem);
    });

    // Add event listeners to category links
    aiCategoryList.querySelectorAll('.category-link').forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const selectedCategory = event.currentTarget.dataset.category;
            
            // Remove active class from previous and add to current
            aiCategoryList.querySelectorAll('.category-link').forEach(l => l.classList.remove('active'));
            event.currentTarget.classList.add('active');

            currentCategory = selectedCategory; // Update current category
            filterAndRenderTools(document.getElementById('aiSearchInput').value, currentCategory);
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    renderCategoriesSidebar();
    filterAndRenderTools(); // Render all tools initially

    document.getElementById('aiSearchInput').addEventListener('input', (event) => {
        filterAndRenderTools(event.target.value, currentCategory);
    });

    // Automatically click "All Categories" to show all tools first
    const allCategoriesLink = document.querySelector('.category-link[data-category="All Categories"]');
    if (allCategoriesLink) {
        allCategoriesLink.click();
    }
});
