<?php
require_once 'frontend/includes/header.php';
?>

<div class="websites-wrapper d-flex">
    <!-- Websites Sidebar -->
    <aside id="websitesSidebar" class="websites-sidebar">
        <div class="sidebar-header">
            <h4>Website Categories</h4>
        </div>
        <ul class="list-group list-group-flush" id="websiteCategoryList">
            <!-- Categories will be dynamically loaded here by JavaScript -->
        </ul>
    </aside>

    <!-- Main Content Area -->
    <main class="websites-main-content">
        <div class="container-fluid py-4">
            <h1 class="text-center mb-4 smart-adviser-heading">Useful Websites for Students</h1>

            <div class="row justify-content-center mb-4">
                <div class="col-md-8">
                    <input type="text" id="websitesSearchInput" class="form-control smart-adviser-search-bar" placeholder="Search websites (e.g., coding, exams, notes)..." aria-label="Search websites">
                </div>
            </div>

            <div id="websitesDisplayArea">
                <!-- Website Cards will be dynamically loaded here by JavaScript -->
            </div>
            <div class="row mt-5">
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-graduation-cap fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title text-dark">Khan Academy</h5>
                            <p class="card-text text-muted">Free, world-class education for anyone, anywhere.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-code fa-3x text-success"></i>
                            </div>
                            <h5 class="card-title text-dark">W3Schools</h5>
                            <p class="card-text text-muted">The world's largest web developer site.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-book fa-3x text-warning"></i>
                            </div>
                            <h5 class="card-title text-dark">Coursera</h5>
                            <p class="card-text text-muted">Build skills with courses, certificates, and degrees.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-atom fa-3x text-danger"></i>
                            </div>
                            <h5 class="card-title text-dark">Brilliant</h5>
                            <p class="card-text text-muted">Master concepts in math, science, and computer science.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-laptop-code fa-3x text-dark"></i>
                            </div>
                            <h5 class="card-title text-dark">Codecademy</h5>
                            <p class="card-text text-muted">Learn to code interactively, for free.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-language fa-3x text-success"></i>
                            </div>
                            <h5 class="card-title text-dark">Duolingo</h5>
                            <p class="card-text text-muted">The world's best way to learn a language.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-chalkboard-teacher fa-3x text-danger"></i>
                            </div>
                            <h5 class="card-title text-dark">Udemy</h5>
                            <p class="card-text text-muted">Online courses on anything from coding to business.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-university fa-3x text-dark"></i>
                            </div>
                            <h5 class="card-title text-dark">edX</h5>
                            <p class="card-text text-muted">Access 2000+ free online courses from top universities.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-layer-group fa-3x text-warning"></i>
                            </div>
                            <h5 class="card-title text-dark">Stack Overflow</h5>
                            <p class="card-text text-muted">Public platform building the definitive collection of coding questions.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-clone fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title text-dark">Quizlet</h5>
                            <p class="card-text text-muted">Simple free learning tools for students and teachers.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-terminal fa-3x text-success"></i>
                            </div>
                            <h5 class="card-title text-dark">GeeksforGeeks</h5>
                            <p class="card-text text-muted">A computer science portal for geeks.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-lightbulb fa-3x text-danger"></i>
                            </div>
                            <h5 class="card-title text-dark">TED Talks</h5>
                            <p class="card-text text-muted">Influential videos from expert speakers on education and more.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-globe fa-3x text-secondary"></i>
                            </div>
                            <h5 class="card-title text-dark">Wikipedia</h5>
                            <p class="card-text text-muted">The free encyclopedia that anyone can edit.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-calculator fa-3x text-warning"></i>
                            </div>
                            <h5 class="card-title text-dark">Wolfram Alpha</h5>
                            <p class="card-text text-muted">Computational intelligence to answer your questions.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fab fa-github fa-3x text-dark"></i>
                            </div>
                            <h5 class="card-title text-dark">GitHub</h5>
                            <p class="card-text text-muted">Platform for version control and collaboration.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fab fa-medium fa-3x text-dark"></i>
                            </div>
                            <h5 class="card-title text-dark">Medium</h5>
                            <p class="card-text text-muted">Read articles on programming, data science, and more.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fab fa-hackerrank fa-3x text-success"></i>
                            </div>
                            <h5 class="card-title text-dark">HackerRank</h5>
                            <p class="card-text text-muted">Practice coding problems and prepare for interviews.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fab fa-dev fa-3x text-dark"></i>
                            </div>
                            <h5 class="card-title text-dark">Dev.to</h5>
                            <p class="card-text text-muted">Inclusive social network for software developers.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card website-card h-100 text-center p-4">
                            <div class="mb-3">
                                <i class="fab fa-kaggle fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title text-dark">Kaggle</h5>
                            <p class="card-text text-muted">Community of data scientists and machine learning practitioners.</p>
                            <a href="#" class="btn btn-outline-primary rounded-pill mt-2">Visit Site</a>
                        </div>
                    </div>
                </div>
            <div id="noWebsiteResults" class="text-center text-muted mt-4" style="display: none;">No websites found for your search.</div>
        </div>
    </main>
</div>

<?php
require_once 'frontend/includes/footer.php';
?>
<script src="frontend/js/websites_page.js"></script>
