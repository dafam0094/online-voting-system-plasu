<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

// Check if candidate ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_candidates.php");
    exit();
}

$candidate_id = (int)$_GET['id'];

// Get candidate details with election info
$candidate = $conn->query("
    SELECT c.*, e.title as election_title, e.id as election_id,
           cat.name as category_name, e.faculty, e.department
    FROM candidates c
    JOIN elections e ON c.election_id = e.id
    JOIN categories cat ON e.category_id = cat.id
    WHERE c.id = $candidate_id
")->fetch_assoc();

if (!$candidate) {
    header("Location: admin_candidates.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = $conn->real_escape_string($_POST['fullname']);
    $position = $conn->real_escape_string($_POST['position']);
    $manifesto = $conn->real_escape_string($_POST['manifesto']);
    
    // Handle photo upload
    $photo = $candidate['photo']; // Keep existing photo by default
    
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
        $file_type = $_FILES['photo']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $target_dir = "uploads/candidates/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            // Delete old photo if exists
            if ($photo && file_exists($photo)) {
                unlink($photo);
            }
            
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $new_filename = time() . '_' . uniqid() . '.' . $ext;
            $photo = $target_dir . $new_filename;
            
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo)) {
                $error = "Failed to upload image.";
                $photo = $candidate['photo']; // Revert to old photo
            }
        } else {
            $error = "Only JPG, PNG and GIF images are allowed.";
        }
    }
    
    // Remove photo if requested
    if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
        if ($candidate['photo'] && file_exists($candidate['photo'])) {
            unlink($candidate['photo']);
        }
        $photo = null;
    }
    
    if (empty($error)) {
        $update = $conn->prepare("
            UPDATE candidates 
            SET fullname = ?, position = ?, manifesto = ?, photo = ? 
            WHERE id = ?
        ");
        $update->bind_param("ssssi", $fullname, $position, $manifesto, $photo, $candidate_id);
        
        if ($update->execute()) {
            $message = "Candidate updated successfully!";
            // Refresh candidate data
            $candidate = $conn->query("
                SELECT c.*, e.title as election_title, e.id as election_id,
                       cat.name as category_name, e.faculty, e.department
                FROM candidates c
                JOIN elections e ON c.election_id = e.id
                JOIN categories cat ON e.category_id = cat.id
                WHERE c.id = $candidate_id
            ")->fetch_assoc();
        } else {
            $error = "Error updating candidate: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Candidate - <?= htmlspecialchars($candidate['fullname']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .preview-image { max-width: 200px; max-height: 200px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-4">
                    <h4 class="text-white text-center">PLASU Voting</h4>
                    <hr class="bg-white">
                    <div class="mt-4">
                        <a href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                        <a href="admin_students.php"><i class="bi bi-people"></i> Students</a>
                        <a href="admin_elections.php"><i class="bi bi-calendar-check"></i> Elections</a>
                        <a href="admin_candidates.php" class="active"><i class="bi bi-person-badge"></i> Candidates</a>
                        <a href="admin_categories.php"><i class="bi bi-tags"></i> Categories</a>
                        <a href="admin_results.php"><i class="bi bi-pie-chart"></i> Results</a>
                        <a href="admin_admins.php"><i class="bi bi-shield-lock"></i> Admins</a>
                        <a href="admin_settings.php"><i class="bi bi-gear"></i> Settings</a>
                        <hr class="bg-white">
                        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-pencil-square"></i> Edit Candidate</h2>
                        <p class="text-muted">
                            <a href="admin_candidates.php?election_id=<?= $candidate['election_id'] ?>" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to Candidates
                            </a>
                        </p>
                    </div>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Election Info Card -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Election Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h4><?= htmlspecialchars($candidate['election_title']) ?></h4>
                                <p>
                                    <span class="badge bg-primary"><?= htmlspecialchars($candidate['category_name']) ?></span>
                                    <?php if ($candidate['faculty']): ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($candidate['faculty']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($candidate['department']): ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($candidate['department']) ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="admin_elections.php" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye"></i> View Election
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Candidate Form -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-person-badge"></i> Candidate Details</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="candidateForm">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Full Name</label>
                                        <input type="text" name="fullname" class="form-control form-control-lg" 
                                               value="<?= htmlspecialchars($candidate['fullname']) ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Position</label>
                                        <input type="text" name="position" class="form-control form-control-lg" 
                                               value="<?= htmlspecialchars($candidate['position']) ?>" required>
                                        <small class="text-muted">e.g., President, Secretary, Treasurer, etc.</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Manifesto / Bio</label>
                                        <textarea name="manifesto" class="form-control" rows="6" required><?= htmlspecialchars($candidate['manifesto']) ?></textarea>
                                        <small class="text-muted">Describe the candidate's vision, goals, and qualifications.</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header bg-secondary text-white">
                                            <h6 class="mb-0"><i class="bi bi-image"></i> Candidate Photo</h6>
                                        </div>
                                        <div class="card-body text-center">
                                            <?php if ($candidate['photo'] && file_exists($candidate['photo'])): ?>
                                                <img src="<?= $candidate['photo'] ?>" class="preview-image mb-3" alt="Candidate Photo">
                                                <div class="form-check mb-3">
                                                    <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="removePhoto">
                                                    <label class="form-check-label text-danger" for="removePhoto">
                                                        <i class="bi bi-trash"></i> Remove current photo
                                                    </label>
                                                </div>
                                            <?php else: ?>
                                                <div class="bg-light p-4 mb-3 rounded">
                                                    <i class="bi bi-person-circle" style="font-size: 80px; color: #ccc;"></i>
                                                    <p class="text-muted mt-2">No photo uploaded</p>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <label class="form-label fw-bold">Upload New Photo</label>
                                            <input type="file" name="photo" class="form-control" accept="image/*" id="photoInput">
                                            <small class="text-muted">Allowed: JPG, PNG, GIF (Max 2MB)</small>
                                            
                                            <div id="previewContainer" class="mt-3" style="display: none;">
                                                <img id="imagePreview" class="preview-image" src="#" alt="Preview">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card mt-3">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Tips</h6>
                                        </div>
                                        <div class="card-body small">
                                            <ul class="mb-0">
                                                <li>Use clear, professional photo</li>
                                                <li>Keep manifesto concise but informative</li>
                                                <li>Position should match election setup</li>
                                                <li>Changes visible immediately</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between">
                                <a href="admin_candidates.php?election_id=<?= $candidate['election_id'] ?>" class="btn btn-secondary btn-lg">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </a>
                                <div>
                                    <button type="button" class="btn btn-warning btn-lg me-2" onclick="previewManifesto()">
                                        <i class="bi bi-eye"></i> Preview
                                    </button>
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-save"></i> Update Candidate
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Candidate Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <?php if ($candidate['photo'] && file_exists($candidate['photo'])): ?>
                        <img src="<?= $candidate['photo'] ?>" class="rounded-circle mb-3" style="width: 120px; height: 120px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                             style="width: 120px; height: 120px; font-size: 48px;">
                            <?= strtoupper(substr($candidate['fullname'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    
                    <h4 id="previewName"><?= htmlspecialchars($candidate['fullname']) ?></h4>
                    <h6 class="text-muted" id="previewPosition"><?= htmlspecialchars($candidate['position']) ?></h6>
                    
                    <div class="alert alert-light mt-3 text-start">
                        <p id="previewManifesto" class="mb-0"><?= nl2br(htmlspecialchars($candidate['manifesto'])) ?></p>
                    </div>
                    
                    <p class="small text-muted mt-2">
                        <i class="bi bi-calendar"></i> Candidate for: <?= htmlspecialchars($candidate['election_title']) ?>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview
        document.getElementById('photoInput').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const container = document.getElementById('previewContainer');
            
            if (e.target.files && e.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    container.style.display = 'block';
                }
                reader.readAsDataURL(e.target.files[0]);
            }
        });
        
        // Preview manifesto
        function previewManifesto() {
            const name = document.querySelector('input[name="fullname"]').value;
            const position = document.querySelector('input[name="position"]').value;
            const manifesto = document.querySelector('textarea[name="manifesto"]').value;
            
            document.getElementById('previewName').textContent = name;
            document.getElementById('previewPosition').textContent = position;
            document.getElementById('previewManifesto').innerHTML = manifesto.replace(/\n/g, '<br>');
            
            new bootstrap.Modal(document.getElementById('previewModal')).show();
        }
        
        // Confirm before leave if changes made
        let formChanged = false;
        document.getElementById('candidateForm').addEventListener('input', function() {
            formChanged = true;
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            }
        });
    </script>
</body>
</html>