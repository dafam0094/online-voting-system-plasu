<?php
include 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

// Get election details
$election = $conn->query("
    SELECT e.*, c.name as category_name 
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.id = $election_id AND e.status = 'active'
")->fetch_assoc();

if (!$election) {
    header("Location: student_dashboard.php");
    exit();
}

// Check if already voted
$check_vote = $conn->query("SELECT id FROM votes WHERE election_id = $election_id AND user_id = $user_id");
if ($check_vote->num_rows > 0) {
    header("Location: student_dashboard.php?voted=1");
    exit();
}

// Get voting code
$code = $conn->query("
    SELECT * FROM voting_codes 
    WHERE user_id = $user_id AND is_used = FALSE AND expires_at > NOW()
    ORDER BY created_at DESC LIMIT 1
")->fetch_assoc();

if (!$code) {
    header("Location: student_dashboard.php?code_expired=1");
    exit();
}

// Get candidates
$candidates = $conn->query("SELECT * FROM candidates WHERE election_id = $election_id ORDER BY position, fullname");

$error = '';
$success = '';

// Process vote
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $candidate_id = (int)$_POST['candidate_id'];
    $voting_code = $_POST['voting_code'];
    
    // Verify code
    if ($voting_code != $code['code']) {
        $error = "Invalid voting code!";
    } else {
        // Prepare vote data (encryption would go here in production)
        $vote_data = json_encode([
            'election_id' => $election_id,
            'candidate_id' => $candidate_id,
            'user_id' => $user_id,
            'timestamp' => time()
        ]);
        
        // Simple encryption placeholder (use actual AES-256 in production)
        $encrypted_vote = base64_encode($vote_data);
        
        // Record vote
        $conn->query("INSERT INTO votes (election_id, candidate_id, user_id, voting_code_id, encrypted_vote) 
                      VALUES ($election_id, $candidate_id, $user_id, {$code['id']}, '$encrypted_vote')");
        
        // Mark code as used
        $conn->query("UPDATE voting_codes SET is_used = TRUE WHERE id = {$code['id']}");
        
        // Update results
        $conn->query("INSERT INTO results (election_id, candidate_id, vote_count) 
                      VALUES ($election_id, $candidate_id, 1)
                      ON DUPLICATE KEY UPDATE vote_count = vote_count + 1");
        
        header("Location: student_dashboard.php?vote_success=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cast Your Vote - <?= $election['title'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .candidate-card { cursor: pointer; transition: all 0.3s; border: 2px solid transparent; }
        .candidate-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .candidate-card.selected { border-color: #28a745; background-color: #f0fff4; }
        .voting-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 0; margin-bottom: 30px; }
    </style>
</head>
<body>
    <div class="voting-header">
        <div class="container">
            <h2><?= $election['title'] ?></h2>
            <p class="lead"><?= $election['description'] ?></p>
            <p><i class="bi bi-clock"></i> Voting ends: <?= date('M d, Y H:i', strtotime($election['end_date'])) ?></p>
        </div>
    </div>
    
    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" id="voteForm">
            <div class="row mb-4">
                <div class="col-md-6 offset-md-3">
                    <div class="card">
                        <div class="card-body">
                            <label class="form-label"><strong>Your Voting Code</strong></label>
                            <input type="text" name="voting_code" class="form-control form-control-lg text-center" 
                                   value="<?= $code['code'] ?>" readonly>
                            <small class="text-muted">This code is unique to you. Do not share.</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <h4 class="mb-4">Select Your Candidate</h4>
            
            <div class="row">
                <?php while($cand = $candidates->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card candidate-card" onclick="selectCandidate(<?= $cand['id'] ?>)">
                        <div class="card-body text-center">
                            <?php if ($cand['photo']): ?>
                                <img src="<?= $cand['photo'] ?>" class="rounded-circle mb-3" width="100" height="100" alt="Candidate">
                            <?php else: ?>
                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                     style="width: 100px; height: 100px; font-size: 40px;">
                                    <?= strtoupper(substr($cand['fullname'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            
                            <h5><?= $cand['fullname'] ?></h5>
                            <p class="text-muted"><?= $cand['position'] ?></p>
                            <p class="small"><?= substr($cand['manifesto'], 0, 100) ?>...</p>
                            
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="candidate_id" 
                                       value="<?= $cand['id'] ?>" id="cand<?= $cand['id'] ?>" required>
                                <label class="form-check-label" for="cand<?= $cand['id'] ?>">
                                    Select this candidate
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <div class="text-center mt-4 mb-5">
                <button type="submit" class="btn btn-success btn-lg px-5" onclick="return confirm('Are you sure? You cannot change your vote after submission.')">
                    <i class="bi bi-check-circle"></i> Cast Your Vote
                </button>
                <a href="student_dashboard.php" class="btn btn-outline-secondary btn-lg px-5 ms-2">Cancel</a>
            </div>
        </form>
    </div>
    
    <script>
    function selectCandidate(id) {
        // Remove selected class from all cards
        document.querySelectorAll('.candidate-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        // Add selected class to clicked card
        event.currentTarget.classList.add('selected');
        
        // Check the radio button
        document.getElementById('cand' + id).checked = true;
    }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>