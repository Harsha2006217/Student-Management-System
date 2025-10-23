<?php
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_department'])) {
        $department_name = trim($_POST['department_name']);
        
        if (empty($department_name)) {
            $error = "Afdeling naam is verplicht!";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO departments (department_name) VALUES (?)");
                $stmt->execute([$department_name]);
                $success = "Afdeling succesvol toegevoegd!";
            } catch(PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Afdeling bestaat al!";
                } else {
                    $error = "Fout bij toevoegen afdeling: " . $e->getMessage();
                }
            }
        }
    }
    
    if (isset($_POST['edit_department'])) {
        $department_id = $_POST['department_id'];
        $department_name = trim($_POST['department_name']);
        
        if (empty($department_name)) {
            $error = "Afdeling naam is verplicht!";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE departments SET department_name = ? WHERE department_id = ?");
                $stmt->execute([$department_name, $department_id]);
                $success = "Afdeling succesvol bijgewerkt!";
            } catch(PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Afdeling bestaat al!";
                } else {
                    $error = "Fout bij bijwerken afdeling: " . $e->getMessage();
                }
            }
        }
    }
    
    if (isset($_POST['delete_department'])) {
        $department_id = $_POST['department_id'];
        
        try {
            // Check if department has courses
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE department_id = ?");
            $stmt->execute([$department_id]);
            $courseCount = $stmt->fetchColumn();
            
            if ($courseCount > 0) {
                $error = "Kan afdeling niet verwijderen omdat er cursussen aan gekoppeld zijn!";
            } else {
                $stmt = $pdo->prepare("DELETE FROM departments WHERE department_id = ?");
                $stmt->execute([$department_id]);
                $success = "Afdeling succesvol verwijderd!";
            }
        } catch(PDOException $e) {
            $error = "Fout bij verwijderen afdeling: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['add_course'])) {
        $course_name = trim($_POST['course_name']);
        $description = trim($_POST['description']);
        $department_id = $_POST['department_id'];
        
        if (empty($course_name)) {
            $error = "Cursus naam is verplicht!";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO courses (course_name, description, department_id) VALUES (?, ?, ?)");
                $stmt->execute([$course_name, $description, $department_id]);
                $success = "Cursus succesvol toegevoegd!";
            } catch(PDOException $e) {
                $error = "Fout bij toevoegen cursus: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['edit_course'])) {
        $course_id = $_POST['course_id'];
        $course_name = trim($_POST['course_name']);
        $description = trim($_POST['description']);
        $department_id = $_POST['department_id'];
        
        if (empty($course_name)) {
            $error = "Cursus naam is verplicht!";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE courses SET course_name = ?, description = ?, department_id = ? WHERE course_id = ?");
                $stmt->execute([$course_name, $description, $department_id, $course_id]);
                $success = "Cursus succesvol bijgewerkt!";
            } catch(PDOException $e) {
                $error = "Fout bij bijwerken cursus: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['delete_course'])) {
        $course_id = $_POST['course_id'];
        
        try {
            // Check if course has students
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE course_id = ?");
            $stmt->execute([$course_id]);
            $studentCount = $stmt->fetchColumn();
            
            if ($studentCount > 0) {
                $error = "Kan cursus niet verwijderen omdat er studenten aan gekoppeld zijn!";
            } else {
                $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id = ?");
                $stmt->execute([$course_id]);
                $success = "Cursus succesvol verwijderd!";
            }
        } catch(PDOException $e) {
            $error = "Fout bij verwijderen cursus: " . $e->getMessage();
        }
    }
}

// Get all departments and courses
$departments = $pdo->query("SELECT * FROM departments ORDER BY department_name")->fetchAll();
$courses = $pdo->query("SELECT c.*, d.department_name FROM courses c JOIN departments d ON c.department_id = d.department_id ORDER BY d.department_name, c.course_name")->fetchAll();

// Get statistics
$totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalDepartments = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalResults = $pdo->query("SELECT COUNT(*) FROM results")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e54c8;
            --secondary-color: #8f94fb;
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
        
        .btn-primary {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background: linear-gradient(45deg, #3a40b0, #6a70e0);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 84, 200, 0.3);
        }
        
        .table-actions {
            white-space: nowrap;
        }
        
        .stat-card {
            text-align: center;
            padding: 25px 15px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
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
        
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
            }
            
            .main-content {
                padding: 15px;
            }
            
            .table-actions {
                white-space: normal;
            }
            
            .table-actions .btn {
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-graduation-cap me-2"></i>Admin Portaal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <i class="fas fa-user-shield me-1"></i>Welkom, <?php echo $_SESSION['admin_username']; ?>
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
                        <li><a href="#departments"><i class="fas fa-building"></i> Afdelingen</a></li>
                        <li><a href="#courses"><i class="fas fa-book"></i> Cursussen</a></li>
                        <li><a href="#students"><i class="fas fa-users"></i> Studenten</a></li>
                        <li><a href="#statistics"><i class="fas fa-chart-pie"></i> Statistieken</a></li>
                    </ul>
                </div>
            </div>

            <!-- Main content -->
            <div class="col-md-9 col-lg-10 ml-sm-auto main-content">
                <!-- Dashboard Header -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="mb-0">Admin Dashboard</h2>
                        <p class="text-muted">Beheer studenten, cursussen en afdelingen</p>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-5" id="statistics">
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-primary"><?php echo $totalStudents; ?></div>
                            <div class="text-muted">Totaal Studenten</div>
                            <i class="fas fa-users fa-2x text-primary mt-3"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-success"><?php echo $totalDepartments; ?></div>
                            <div class="text-muted">Afdelingen</div>
                            <i class="fas fa-building fa-2x text-success mt-3"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-info"><?php echo $totalCourses; ?></div>
                            <div class="text-muted">Cursussen</div>
                            <i class="fas fa-book fa-2x text-info mt-3"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="stat-number text-warning"><?php echo $totalResults; ?></div>
                            <div class="text-muted">Resultaten</div>
                            <i class="fas fa-chart-bar fa-2x text-warning mt-3"></i>
                        </div>
                    </div>
                </div>

                <!-- Departments Section -->
                <div class="row mb-5" id="departments">
                    <div class="col-12">
                        <h4 class="section-title">Beheer Afdelingen</h4>
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Afdelingen Overzicht</h5>
                                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                                    <i class="fas fa-plus me-1"></i> Nieuwe Afdeling
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if ($departments): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Afdeling Naam</th>
                                                    <th>Aantal Cursussen</th>
                                                    <th>Aanmaak Datum</th>
                                                    <th>Acties</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($departments as $dept): ?>
                                                    <?php
                                                    // Count courses in this department
                                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE department_id = ?");
                                                    $stmt->execute([$dept['department_id']]);
                                                    $courseCount = $stmt->fetchColumn();
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $dept['department_id']; ?></td>
                                                        <td>
                                                            <strong><?php echo $dept['department_name']; ?></strong>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-info"><?php echo $courseCount; ?> cursus(sen)</span>
                                                        </td>
                                                        <td><?php echo date('j M Y', strtotime($dept['created_at'])); ?></td>
                                                        <td class="table-actions">
                                                            <button class="btn btn-sm btn-warning" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#editDepartmentModal"
                                                                    data-id="<?php echo $dept['department_id']; ?>"
                                                                    data-name="<?php echo $dept['department_name']; ?>">
                                                                <i class="fas fa-edit"></i> Bewerk
                                                            </button>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="department_id" value="<?php echo $dept['department_id']; ?>">
                                                                <button type="submit" name="delete_department" class="btn btn-sm btn-danger" 
                                                                        onclick="return confirm('Weet u zeker dat u deze afdeling wilt verwijderen?')">
                                                                    <i class="fas fa-trash"></i> Verwijder
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Nog geen afdelingen toegevoegd.</p>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                                            <i class="fas fa-plus me-1"></i> Voeg Eerste Afdeling Toe
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Courses Section -->
                <div class="row mb-5" id="courses">
                    <div class="col-12">
                        <h4 class="section-title">Beheer Cursussen</h4>
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Cursussen Overzicht</h5>
                                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                                    <i class="fas fa-plus me-1"></i> Nieuwe Cursus
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if ($courses): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Cursus Naam</th>
                                                    <th>Beschrijving</th>
                                                    <th>Afdeling</th>
                                                    <th>Aanmaak Datum</th>
                                                    <th>Acties</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($courses as $course): ?>
                                                    <tr>
                                                        <td><?php echo $course['course_id']; ?></td>
                                                        <td>
                                                            <strong><?php echo $course['course_name']; ?></strong>
                                                        </td>
                                                        <td>
                                                            <?php 
                                                            if (strlen($course['description']) > 50) {
                                                                echo substr($course['description'], 0, 50) . '...';
                                                            } else {
                                                                echo $course['description'] ?: '<span class="text-muted">Geen beschrijving</span>';
                                                            }
                                                            ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-primary"><?php echo $course['department_name']; ?></span>
                                                        </td>
                                                        <td><?php echo date('j M Y', strtotime($course['created_at'])); ?></td>
                                                        <td class="table-actions">
                                                            <button class="btn btn-sm btn-warning" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#editCourseModal"
                                                                    data-id="<?php echo $course['course_id']; ?>"
                                                                    data-name="<?php echo $course['course_name']; ?>"
                                                                    data-description="<?php echo $course['description']; ?>"
                                                                    data-department="<?php echo $course['department_id']; ?>">
                                                                <i class="fas fa-edit"></i> Bewerk
                                                            </button>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                                                                <button type="submit" name="delete_course" class="btn btn-sm btn-danger" 
                                                                        onclick="return confirm('Weet u zeker dat u deze cursus wilt verwijderen?')">
                                                                    <i class="fas fa-trash"></i> Verwijder
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Nog geen cursussen toegevoegd.</p>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                                            <i class="fas fa-plus me-1"></i> Voeg Eerste Cursus Toe
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students Section -->
                <div class="row" id="students">
                    <div class="col-12">
                        <h4 class="section-title">Studenten Overzicht</h4>
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Geregistreerde Studenten</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $students = $pdo->query("SELECT s.*, c.course_name, d.department_name 
                                                         FROM students s 
                                                         JOIN courses c ON s.course_id = c.course_id 
                                                         JOIN departments d ON c.department_id = d.department_id
                                                         ORDER BY s.created_at DESC")->fetchAll();
                                ?>
                                <?php if ($students): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Rolnummer</th>
                                                    <th>Naam</th>
                                                    <th>Cursus</th>
                                                    <th>Afdeling</th>
                                                    <th>Registratie Datum</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($students as $student): ?>
                                                    <tr>
                                                        <td><?php echo $student['id']; ?></td>
                                                        <td>
                                                            <code><?php echo $student['rolenumber']; ?></code>
                                                        </td>
                                                        <td>
                                                            <strong><?php echo $student['name']; ?></strong>
                                                        </td>
                                                        <td><?php echo $student['course_name']; ?></td>
                                                        <td><?php echo $student['department_name']; ?></td>
                                                        <td><?php echo date('j M Y', strtotime($student['created_at'])); ?></td>
                                                        <td>
                                                            <span class="badge bg-success">Actief</span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Nog geen studenten geregistreerd.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Department Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nieuwe Afdeling Toevoegen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="department_name" class="form-label">Afdeling Naam</label>
                            <input type="text" class="form-control" id="department_name" name="department_name" required 
                                   placeholder="Voer afdeling naam in">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuleren</button>
                        <button type="submit" name="add_department" class="btn btn-primary">Afdeling Toevoegen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Department Modal -->
    <div class="modal fade" id="editDepartmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Afdeling Bewerken</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="edit_department_id" name="department_id">
                        <div class="mb-3">
                            <label for="edit_department_name" class="form-label">Afdeling Naam</label>
                            <input type="text" class="form-control" id="edit_department_name" name="department_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuleren</button>
                        <button type="submit" name="edit_department" class="btn btn-primary">Afdeling Bijwerken</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Course Modal -->
    <div class="modal fade" id="addCourseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nieuwe Cursus Toevoegen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="course_name" class="form-label">Cursus Naam</label>
                            <input type="text" class="form-control" id="course_name" name="course_name" required 
                                   placeholder="Voer cursus naam in">
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Beschrijving</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Voer cursus beschrijving in (optioneel)"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="department_id" class="form-label">Afdeling</label>
                            <select class="form-select" id="department_id" name="department_id" required>
                                <option value="">Selecteer Afdeling</option>
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?php echo $dept['department_id']; ?>"><?php echo $dept['department_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuleren</button>
                        <button type="submit" name="add_course" class="btn btn-primary">Cursus Toevoegen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Course Modal -->
    <div class="modal fade" id="editCourseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cursus Bewerken</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="edit_course_id" name="course_id">
                        <div class="mb-3">
                            <label for="edit_course_name" class="form-label">Cursus Naam</label>
                            <input type="text" class="form-control" id="edit_course_name" name="course_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Beschrijving</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit_department_id" class="form-label">Afdeling</label>
                            <select class="form-select" id="edit_department_id" name="department_id" required>
                                <option value="">Selecteer Afdeling</option>
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?php echo $dept['department_id']; ?>"><?php echo $dept['department_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuleren</button>
                        <button type="submit" name="edit_course" class="btn btn-primary">Cursus Bijwerken</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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

        // Edit Department Modal
        const editDepartmentModal = document.getElementById('editDepartmentModal');
        editDepartmentModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const departmentId = button.getAttribute('data-id');
            const departmentName = button.getAttribute('data-name');
            
            document.getElementById('edit_department_id').value = departmentId;
            document.getElementById('edit_department_name').value = departmentName;
        });

        // Edit Course Modal
        const editCourseModal = document.getElementById('editCourseModal');
        editCourseModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const courseId = button.getAttribute('data-id');
            const courseName = button.getAttribute('data-name');
            const description = button.getAttribute('data-description');
            const departmentId = button.getAttribute('data-department');
            
            document.getElementById('edit_course_id').value = courseId;
            document.getElementById('edit_course_name').value = courseName;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_department_id').value = departmentId;
        });

        // Reset form when modal is closed
        const addDepartmentModal = document.getElementById('addDepartmentModal');
        addDepartmentModal.addEventListener('hidden.bs.modal', function() {
            document.getElementById('addDepartmentModal').querySelector('form').reset();
        });

        const addCourseModal = document.getElementById('addCourseModal');
        addCourseModal.addEventListener('hidden.bs.modal', function() {
            document.getElementById('addCourseModal').querySelector('form').reset();
        });
    </script>
</body>
</html>