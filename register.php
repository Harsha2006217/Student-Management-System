<?php
include 'config.php';

if (isset($_SESSION['user_id']) || isset($_SESSION['admin_id'])) {
    if (isset($_SESSION['user_id'])) {
        header("Location: student_dashboard.php");
    } else {
        header("Location: admin_dashboard.php");
    }
    exit();
}

$success = '';
$error = '';

// Get departments for dropdown
$departments = $pdo->query("SELECT * FROM departments ORDER BY department_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $department_id = $_POST['department_id'];
    $course_id = $_POST['course_id'];
    
    if (empty($name)) {
        $error = "Naam is verplicht!";
    } elseif ($password !== $confirm_password) {
        $error = "Wachtwoorden komen niet overeen!";
    } elseif (strlen($password) < 6) {
        $error = "Wachtwoord moet minimaal 6 tekens lang zijn!";
    } else {
        // Generate role number
        $rolenumber = generateRoleNumber($pdo);
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $pdo->beginTransaction();
            
            // Insert student
            $stmt = $pdo->prepare("INSERT INTO students (rolenumber, name, password, course_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$rolenumber, $name, $hashed_password, $course_id]);
            
            // Add a sample result for the student
            $student_id = $pdo->lastInsertId();
            $marks = rand(60, 95); // Random marks between 60-95
            $grade = calculateGrade($marks);
            
            $stmt = $pdo->prepare("INSERT INTO results (student_id, course_id, marks, grade) VALUES (?, ?, ?, ?)");
            $stmt->execute([$student_id, $course_id, $marks, $grade]);
            
            $pdo->commit();
            
            $success = "Registratie succesvol! Uw Rolnummer is: <strong>$rolenumber</strong>. Bewaar dit goed voor het inloggen.";
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = "Registratie mislukt: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registratie</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .register-container:hover {
            transform: translateY(-5px);
        }
        .register-header {
            background: linear-gradient(45deg, #4e54c8, #8f94fb);
            color: white;
            padding: 35px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .register-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255,255,255,0.1);
            transform: rotate(45deg);
        }
        .register-form {
            padding: 40px;
        }
        .form-control, .form-select {
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #4e54c8;
            box-shadow: 0 0 0 0.2rem rgba(78, 84, 200, 0.25);
        }
        .btn-register {
            background: linear-gradient(45deg, #4e54c8, #8f94fb);
            border: none;
            border-radius: 10px;
            padding: 15px;
            color: white;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            font-size: 16px;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(78, 84, 200, 0.3);
        }
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }
        .password-strength {
            height: 5px;
            margin-top: -15px;
            margin-bottom: 15px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #4e54c8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="register-container">
                    <div class="register-header">
                        <i class="fas fa-user-plus feature-icon"></i>
                        <h2 class="mb-3">Student Registratie</h2>
                        <p class="mb-0">Maak uw student account aan</p>
                    </div>
                    <div class="register-form">
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <div class="text-center">
                                <a href="index.php" class="btn btn-register">Naar Login Pagina</a>
                            </div>
                        <?php else: ?>
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            <form method="POST" id="registrationForm">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Volledige Naam</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="name" name="name" required 
                                               placeholder="Voer uw volledige naam in" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="department_id" class="form-label">Afdeling</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-building"></i></span>
                                        <select class="form-select" id="department_id" name="department_id" required>
                                            <option value="">Selecteer Afdeling</option>
                                            <?php foreach($departments as $dept): ?>
                                                <option value="<?php echo $dept['department_id']; ?>" 
                                                    <?php echo (isset($_POST['department_id']) && $_POST['department_id'] == $dept['department_id']) ? 'selected' : ''; ?>>
                                                    <?php echo $dept['department_name']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="course_id" class="form-label">Cursus</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-book"></i></span>
                                        <select class="form-select" id="course_id" name="course_id" required disabled>
                                            <option value="">Selecteer Cursus</option>
                                        </select>
                                    </div>
                                    <div class="form-text">Selecteer eerst een afdeling om beschikbare cursussen te zien</div>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Wachtwoord</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required 
                                               placeholder="Minimaal 6 tekens" minlength="6">
                                    </div>
                                    <div class="password-strength" id="passwordStrength"></div>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Bevestig Wachtwoord</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                                               placeholder="Herhaal uw wachtwoord">
                                    </div>
                                    <div class="form-text" id="passwordMatch"></div>
                                </div>
                                <button type="submit" class="btn btn-register" id="registerBtn">
                                    <i class="fas fa-user-plus me-2"></i>Registreer
                                </button>
                            </form>
                            <div class="login-link">
                                <p>Heeft u al een account? <a href="index.php" class="text-decoration-none">Login hier</a></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Department change handler
        document.getElementById('department_id').addEventListener('change', function() {
            var departmentId = this.value;
            var courseSelect = document.getElementById('course_id');
            
            if (departmentId) {
                // Show loading state
                courseSelect.innerHTML = '<option value="">Laden...</option>';
                courseSelect.disabled = false;
                
                // Fetch courses for selected department
                fetch('get_courses.php?department_id=' + departmentId)
                    .then(response => response.json())
                    .then(data => {
                        courseSelect.innerHTML = '<option value="">Selecteer Cursus</option>';
                        data.forEach(function(course) {
                            var option = document.createElement('option');
                            option.value = course.course_id;
                            option.textContent = course.course_name;
                            courseSelect.appendChild(option);
                        });
                    })
                    .catch(error => {
                        courseSelect.innerHTML = '<option value="">Fout bij laden</option>';
                        console.error('Error:', error);
                    });
            } else {
                courseSelect.innerHTML = '<option value="">Selecteer Cursus</option>';
                courseSelect.disabled = true;
            }
        });

        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            var password = this.value;
            var strengthBar = document.getElementById('passwordStrength');
            var strength = 0;
            
            if (password.length >= 6) strength += 25;
            if (password.match(/[a-z]/)) strength += 25;
            if (password.match(/[A-Z]/)) strength += 25;
            if (password.match(/[0-9]/)) strength += 25;
            
            strengthBar.style.width = strength + '%';
            
            if (strength < 50) {
                strengthBar.style.backgroundColor = '#dc3545';
            } else if (strength < 75) {
                strengthBar.style.backgroundColor = '#ffc107';
            } else {
                strengthBar.style.backgroundColor = '#28a745';
            }
        });

        // Password confirmation check
        document.getElementById('confirm_password').addEventListener('input', function() {
            var password = document.getElementById('password').value;
            var confirmPassword = this.value;
            var matchText = document.getElementById('passwordMatch');
            
            if (confirmPassword) {
                if (password === confirmPassword) {
                    matchText.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> Wachtwoorden komen overeen</span>';
                } else {
                    matchText.innerHTML = '<span class="text-danger"><i class="fas fa-times"></i> Wachtwoorden komen niet overeen</span>';
                }
            } else {
                matchText.innerHTML = '';
            }
        });

        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            var password = document.getElementById('password').value;
            var confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Wachtwoorden komen niet overeen!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Wachtwoord moet minimaal 6 tekens lang zijn!');
                return false;
            }
        });
    </script>
</body>
</html>