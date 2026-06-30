// tests/parent_dashboard.test.js

// Mock the fetch function
global.fetch = jest.fn(() =>
  Promise.resolve({
    json: () => Promise.resolve({ success: true, data: {} }),
  })
);

// Mock Chart.js
global.Chart = jest.fn(() => ({
    destroy: jest.fn(),
}));

describe('parent_dashboard.js', () => {
    beforeEach(() => {
        // Clear all instances and calls to constructor and all methods:
        fetch.mockClear();
        Chart.mockClear();
        document.body.innerHTML = '';
    });

    test('should NOT fetch data if data-studentid attribute is not present', () => {
        // Set up our document body
        document.body.innerHTML = `
            <div class="parent-dashboard-container"></div>
        `;

        // Load the script
        require('../frontend/js/parent_dashboard');

        // Expect fetch not to have been called
        expect(fetch).not.toHaveBeenCalled();
    });

    test('should fetch data if data-studentid attribute is present', () => {
        // Set up our document body
        document.body.innerHTML = `
            <div class="parent-dashboard-container">
                <div class="dashboard-grid" data-studentid="123">
                    <canvas id="weeklyStudyChart"></canvas>
                    <canvas id="focusScoreChart"></canvas>
                    <div id="alerts-list"></div>
                    <ul id="ai-insights-list"></ul>
                    <ul id="parent-suggestions-list"></ul>
                    <span id="planned-hours"></span>
                    <span id="completed-hours"></span>
                    <span id="tasks-done"></span>
                    <span id="total-tasks"></span>
                    <span id="study-status"></span>
                    <span id="study-completion-status"></span>
                    <span id="focus-minutes"></span>
                    <span id="streak-count"></span>
                    <span id="mood-indicator"></span>
                    <span id="distraction-score"></span>
                    <span id="weekly-total-minutes"></span>
                    <span id="weekly-best-day"></span>
                    <span id="weekly-weakest-day"></span>
                    <span id="weekly-streak"></span>
                    <span id="weekly-motivation"></span>
                    <span id="weekly-top-topic"></span>
                </div>
            </div>
        `;

        // Load the script
        require('../frontend/js/parent_dashboard');

        // Expect fetch to have been called
        expect(fetch).toHaveBeenCalledWith('backend/php/parent-dashboard-data.php');
    });

    test('should render task summary when data is available', async () => {
        // Set up the HTML
        document.body.innerHTML = `
            <div class="parent-dashboard-container">
                <div id="studentDashboardData" class="dashboard-data-section">
                    <ul id="completed-tasks-list"></ul>
                    <ul id="incomplete-tasks-list"></ul>
                </div>
            </div>
            <script src="../frontend/js/parent_dashboard.js"></script>
        `;

        const mockData = {
            success: true,
            data: {
                task_summary: {
                    completed: [{ title: 'Completed Task 1' }],
                    incomplete: [{ title: 'Incomplete Task 1' }, { title: 'Incomplete Task 2' }]
                },
                today_summary: {},
                insight_cards: {},
                charts: {},
                missed_alerts: [],
                weekly_summary: {},
                ai_insights: [],
                parent_suggestions: []
            }
        };

        fetch.mockImplementationOnce(() =>
            Promise.resolve({
                json: () => Promise.resolve(mockData),
            })
        );
        
        // Load the script
        require('../frontend/js/parent_dashboard');

        // Wait for the promises to resolve
        await new Promise(process.nextTick);

        const completedList = document.getElementById('completed-tasks-list');
        const incompleteList = document.getElementById('incomplete-tasks-list');

        expect(completedList.children.length).toBe(1);
        expect(completedList.children[0].textContent).toBe('Completed Task 1');
        expect(incompleteList.children.length).toBe(2);
        expect(incompleteList.children[0].textContent).toBe('Incomplete Task 1');
    });
});
