<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get student details
$stmt = $pdo->prepare("SELECT s.*, c.course_name, c.course_id, d.department_name 
                       FROM students s 
                       JOIN courses c ON s.course_id = c.course_id 
                       JOIN departments d ON c.department_id = d.department_id 
                       WHERE s.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Get student results
$stmt = $pdo->prepare("SELECT r.*, c.course_name 
                       FROM results r 
                       JOIN courses c ON r.course_id = c.course_id 
                       WHERE r.student_id = ? 
                       ORDER BY r.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$results = $stmt->fetchAll();

// Calculate overall performance
$totalMarks = 0;
$totalCourses = count($results);
foreach ($results as $result) {
    $totalMarks += $result['marks'];
}
$averageMarks = $totalCourses > 0 ? round($totalMarks / $totalCourses, 2) : 0;
$overallGrade = calculateGrade($averageMarks);
?>

<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e54c8;
            --secondary-color: #8f94fb;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .sidebar {
            background: #2c3e50;
            color: white;
            min-height: calc(100vh - 56px);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .sidebar a {
            color: #bdc3c7;
            text-decoration: none;
            display: block;
            padding: 15px 20px;
            border-bottom: 1px solid #34495e;
            transition: all 0.3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            color: white;
            background: #34495e;
            border-left: 4px solid var(--primary-color);
        }
        
        .sidebar i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }
        
        .main-content {
            padding: 30px;
            transition: all 0.3s;
        }
        
        .card {
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            border: none;
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
            padding: 20px;
        }
        
        .profile-img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--primary-color);
            margin: 0 auto 20px;
            display: block;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .stat-card {
            text-align: center;
            padding: 20px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .grade-badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .grade-A { background: linear-gradient(45deg, #28a745, #20c997); color: white; }
        .grade-B { background: linear-gradient(45deg, #17a2b8, #6f42c1); color: white; }
        .grade-C { background: linear-gradient(45deg, #ffc107, #fd7e14); color: black; }
        .grade-D { background: linear-gradient(45deg, #fd7e14, #e83e8c); color: white; }
        .grade-F { background: linear-gradient(45deg, #dc3545, #e83e8c); color: white; }
        
        .progress {
            height: 10px;
            margin-bottom: 10px;
        }
        
        .section-title {
            border-left: 5px solid var(--primary-color);
            padding-left: 15px;
            margin-bottom: 25px;
            font-weight: 600;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(78, 84, 200, 0.1);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
            }
            
            .main-content {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-graduation-cap me-2"></i>Student Portaal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <i class="fas fa-user me-1"></i>Welkom, <?php echo $student['name']; ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Uitloggen
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse" id="sidebarMenu">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li><a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                        <li><a href="#profile"><i class="fas fa-user"></i> Profiel</a></li>
                        <li><a href="#results"><i class="fas fa-chart-bar"></i> Resultaten</a></li>
                        <li><a href="#performance"><i class="fas fa-chart-line"></i> Prestaties</a></li>
                    </ul>
                </div>
            </div>

            <!-- Main content -->
            <div class="col-md-9 col-lg-10 ml-sm-auto main-content">
                <!-- Dashboard Header -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="mb-0">Student Dashboard</h2>
                        <p class="text-muted">Overzicht van uw academische prestaties</p>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-5">
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-primary"><?php echo $averageMarks; ?>%</div>
                            <div class="text-muted">Gemiddeld Cijfer</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-success"><?php echo $totalCourses; ?></div>
                            <div class="text-muted">Aantal Cursussen</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-info">
                                <span class="grade-badge grade-<?php echo $overallGrade[0]; ?>">
                                    <?php echo $overallGrade; ?>
                                </span>
                            </div>
                            <div class="text-muted">Algemene Beoordeling</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-warning">
                                <?php 
                                $passed = 0;
                                foreach ($results as $result) {
                                    if ($result['grade'] != 'F') $passed++;
                                }
                                echo $passed . '/' . $totalCourses;
                                ?>
                            </div>
                            <div class="text-muted">Geslaagd</div>
                        </div>
                    </div>
                </div>

                <!-- Profile Section -->
                <div class="row mb-5" id="profile">
                    <div class="col-12">
                        <h4 class="section-title">Profiel Informatie</h4>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($student['name']); ?>&size=150&background=4e54c8&color=ffffff" 
                                     alt="Profiel" class="profile-img">
                                <h4><?php echo $student['name']; ?></h4>
                                <p class="text-muted"><?php echo $student['rolenumber']; ?></p>
                                <div class="mt-3">
                                    <span class="badge bg-primary"><?php echo $student['department_name']; ?></span>
                                    <span class="badge bg-success"><?php echo $student['course_name']; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Student Gegevens</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless">
                                            <tr>
                                                <td><strong>Naam:</strong></td>
                                                <td><?php echo $student['name']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Rolnummer:</strong></td>
                                                <td><?php echo $student['rolenumber']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Afdeling:</strong></td>
                                                <td><?php echo $student['department_name']; ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-borderless">
                                            <tr>
                                                <td><strong>Cursus:</strong></td>
                                                <td><?php echo $student['course_name']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Registratie Datum:</strong></td>
                                                <td><?php echo date('j F Y', strtotime($student['created_at'])); ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Status:</strong></td>
                                                <td><span class="badge bg-success">Actief</span></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Results Section -->
                <div class="row mb-5" id="results">
                    <div class="col-12">
                        <h4 class="section-title">Academische Resultaten</h4>
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Cursus Resultaten</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($results): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Cursus</th>
                                                    <th>Cijfer</th>
                                                    <th>Beoordeling</th>
                                                    <th>Status</th>
                                                    <th>Datum</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($results as $result): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo $result['course_name']; ?></strong>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                                    <div class="progress-bar 
                                                                        <?php 
                                                                        if ($result['marks'] >= 80) echo 'bg-success';
                                                                        elseif ($result['marks'] >= 60) echo 'bg-info';
                                                                        elseif ($result['marks'] >= 40) echo 'bg-warning';
                                                                        else echo 'bg-danger';
                                                                        ?>" 
                                                                        style="width: <?php echo $result['marks']; ?>%">
                                                                    </div>
                                                                </div>
                                                                <span><?php echo $result['marks']; ?>%</span>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="grade-badge grade-<?php echo $result['grade'][0]; ?>">
                                                                <?php echo $result['grade']; ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php 
                                                            if ($result['grade'] == 'F') {
                                                                echo '<span class="badge bg-danger">Niet Geslaagd</span>';
                                                            } else {
                                                                echo '<span class="badge bg-success">Geslaagd</span>';
                                                            }
                                                            ?>
                                                        </td>
                                                        <td><?php echo date('j M Y', strtotime($result['created_at'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Nog geen resultaten beschikbaar.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Section -->
                <div class="row" id="performance">
                    <div class="col-12">
                        <h4 class="section-title">Prestatie Overzicht</h4>
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Academische Prestaties</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Cijferverdeling</h6>
                                        <canvas id="gradeChart" width="400" height="200"></canvas>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Voortgangsoverzicht</h6>
                                        <div class="mt-4">
                                            <?php 
                                            $gradeCount = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
                                            foreach ($results as $result) {
                                                $firstChar = $result['grade'][0];
                                                if (isset($gradeCount[$firstChar])) {
                                                    $gradeCount[$firstChar]++;
                                                }
                                            }
                                            ?>
                                            <?php foreach($gradeCount as $grade => $count): ?>
                                                <?php if ($count > 0): ?>
                                                    <div class="mb-3">
                                                        <div class="d-flex justify-content-between">
                                                            <span>Beoordeling <?php echo $grade; ?></span>
                                                            <span><?php echo $count; ?> cursus(sen)</span>
                                                        </div>
                                                        <div class="progress">
                                                            <div class="progress-bar 
                                                                <?php 
                                                                if ($grade == 'A') echo 'bg-success';
                                                                elseif ($grade == 'B') echo 'bg-info';
                                                                elseif ($grade == 'C') echo 'bg-warning';
                                                                elseif ($grade == 'D') echo 'bg-orange';
                                                                else echo 'bg-danger';
                                                                ?>" 
                                                                style="width: <?php echo ($count / $totalCourses) * 100; ?>%">
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Simple sidebar navigation
        document.querySelectorAll('.sidebar a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
                this.classList.add('active');
                
                // Scroll to section
                document.getElementById(targetId).scrollIntoView({ behavior: 'smooth' });
            });
        });

        // Mobile sidebar toggle
        document.querySelector('.navbar-toggler').addEventListener('click', function() {
            document.getElementById('sidebarMenu').classList.toggle('show');
        });

        // Grade Chart
        const gradeCtx = document.getElementById('gradeChart').getContext('2d');
        const gradeChart = new Chart(gradeCtx, {
            type: 'doughnut',
            data: {
                labels: ['A (80-100%)', 'B (60-79%)', 'C (50-59%)', 'D (40-49%)', 'F (<40%)'],
                datasets: [{
                    data: [
                        <?php echo $gradeCount['A']; ?>,
                        <?php echo $gradeCount['B']; ?>,
                        <?php echo $gradeCount['C']; ?>,
                        <?php echo $gradeCount['D']; ?>,
                        <?php echo $gradeCount['F']; ?>
                    ],
                    backgroundColor: [
                        '#28a745',
                        '#17a2b8',
                        '#ffc107',
                        '#fd7e14',
                        '#dc3545'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>