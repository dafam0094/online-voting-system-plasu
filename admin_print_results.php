<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Check if election ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_elections.php");
    exit();
}

$election_id = (int)$_GET['id'];

// Get election details
$election = $conn->query("
    SELECT e.*, c.name as category_name,
           a.username as created_by_name,
           (SELECT COUNT(*) FROM votes WHERE election_id = e.id) as total_votes,
           (SELECT COUNT(*) FROM candidates WHERE election_id = e.id) as total_candidates,
           (SELECT COUNT(DISTINCT user_id) FROM votes WHERE election_id = e.id) as unique_voters
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    JOIN admin a ON e.created_by = a.id
    WHERE e.id = $election_id
")->fetch_assoc();

if (!$election) {
    header("Location: admin_elections.php");
    exit();
}

// Get candidates with vote counts
$candidates = $conn->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM votes WHERE candidate_id = c.id) as vote_count,
           (SELECT COUNT(*) FROM votes WHERE candidate_id = c.id) * 100.0 / 
           NULLIF((SELECT COUNT(*) FROM votes WHERE election_id = $election_id), 0) as percentage
    FROM candidates c
    WHERE c.election_id = $election_id
    ORDER BY vote_count DESC
");

// Get voting statistics by faculty/department
$faculty_stats = $conn->query("
    SELECT u.faculty, 
           COUNT(DISTINCT u.id) as total_students,
           COUNT(DISTINCT v.user_id) as voted_count,
           COUNT(DISTINCT v.user_id) * 100.0 / COUNT(DISTINCT u.id) as turnout_percentage
    FROM users u
    LEFT JOIN votes v ON u.id = v.user_id AND v.election_id = $election_id
    WHERE u.faculty = '{$election['faculty']}' OR '{$election['category_name']}' = 'SUG'
    GROUP BY u.faculty
    ORDER BY turnout_percentage DESC
");

// Get voting timeline
$timeline = $conn->query("
    SELECT DATE(created_at) as vote_date,
           COUNT(*) as votes_per_day,
           COUNT(DISTINCT user_id) as unique_voters_per_day
    FROM votes
    WHERE election_id = $election_id
    GROUP BY vote_date
    ORDER BY vote_date
");

$total_votes = $election['total_votes'];
$winner_votes = 0;
$winner_name = '';
$winner_position = '';

// Find winner
if ($candidates && $candidates->num_rows > 0) {
    $candidates->data_seek(0);
    while($c = $candidates->fetch_assoc()) {
        if ($c['vote_count'] > $winner_votes) {
            $winner_votes = $c['vote_count'];
            $winner_name = $c['fullname'];
            $winner_position = $c['position'];
        }
    }
    $candidates->data_seek(0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Results - <?= htmlspecialchars($election['title']) ?></title>
    <style>
        /* Print-optimized styles */
        body {
            font-family: 'Times New Roman', Times, serif;
            line-height: 1.6;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 20px;
        }
        
        .print-container {
            max-width: 1100px;
            margin: 0 auto;
            background: white;
            padding: 30px;
        }
        
        /* Header styles */
        .university-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        
        .university-name {
            font-size: 24px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .university-address {
            font-size: 14px;
            color: #333;
        }
        
        .report-title {
            font-size: 28px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .election-info {
            background: #f5f5f5;
            padding: 15px;
            margin-bottom: 30px;
            border-left: 4px solid #333;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 10px;
        }
        
        .info-item {
            font-size: 14px;
        }
        
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 100px;
        }
        
        /* Winner section */
        .winner-section {
            background: #f0f7ff;
            border: 2px solid #0066cc;
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
            border-radius: 10px;
        }
        
        .winner-title {
            font-size: 18px;
            font-weight: bold;
            color: #0066cc;
            margin-bottom: 10px;
        }
        
        .winner-name {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .winner-stats {
            font-size: 16px;
            color: #333;
        }
        
        /* Results table */
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }
        
        .results-table th {
            background: #333;
            color: white;
            font-weight: bold;
            padding: 12px;
            text-align: left;
            font-size: 14px;
        }
        
        .results-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #ddd;
            font-size: 14px;
        }
        
        .results-table tr:last-child td {
            border-bottom: 2px solid #333;
        }
        
        .results-table tr.winner-row {
            background: #fff3cd;
            font-weight: bold;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        /* Stats section */
        .stats-section {
            margin: 30px 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        
        .stat-card {
            border: 1px solid #ddd;
            padding: 15px;
            text-align: center;
            background: #f9f9f9;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #0066cc;
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        /* Faculty turnout */
        .turnout-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .turnout-table th {
            background: #f0f0f0;
            padding: 8px;
            text-align: left;
            font-size: 13px;
        }
        
        .turnout-table td {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }
        
        .progress-bar-bg {
            background: #e0e0e0;
            height: 20px;
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            background: #28a745;
            height: 100%;
            color: white;
            font-size: 11px;
            text-align: center;
            line-height: 20px;
        }
        
        /* Timeline */
        .timeline {
            margin: 20px 0;
        }
        
        .timeline-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px dotted #ccc;
        }
        
        /* Footer */
        .report-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #333;
            font-size: 12px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .signature-line {
            margin-top: 40px;
            border-top: 1px solid #333;
            width: 200px;
            text-align: center;
            font-size: 12px;
            padding-top: 5px;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            z-index: 1000;
        }
        
        .print-button:hover {
            background: #0052a3;
        }
        
        @media print {
            .print-button {
                display: none;
            }
            
            body {
                padding: 0;
            }
            
            .winner-section {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .stat-card {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(0, 0, 0, 0.03);
            pointer-events: none;
            z-index: -1;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">
        <i class="print-icon">🖨️</i> Print / Save as PDF
    </button>
    
    <div class="print-container">
        <!-- Watermark -->
        <div class="watermark">OFFICIAL RESULTS</div>
        
        <!-- University Header -->
        <div class="university-header">
            <div class="university-name">Plateau State University Bokkos</div>
            <div class="university-address">Bokkos, Plateau State, Nigeria</div>
            <div class="report-title">OFFICIAL ELECTION RESULTS</div>
        </div>
        
        <!-- Election Information -->
        <div class="election-info">
            <h3 style="margin-top: 0; margin-bottom: 15px;"><?= strtoupper(htmlspecialchars($election['title'])) ?></h3>
            <div class="info-grid">
                <div class="info-item"><span class="info-label">Category:</span> <?= htmlspecialchars($election['category_name']) ?></div>
                <div class="info-item"><span class="info-label">Status:</span> <?= strtoupper($election['status']) ?></div>
                <div class="info-item"><span class="info-label">Start Date:</span> <?= date('F j, Y \a\t h:i A', strtotime($election['start_date'])) ?></div>
                <div class="info-item"><span class="info-label">End Date:</span> <?= date('F j, Y \a\t h:i A', strtotime($election['end_date'])) ?></div>
                <?php if ($election['faculty']): ?>
                    <div class="info-item"><span class="info-label">Faculty:</span> <?= htmlspecialchars($election['faculty']) ?></div>
                <?php endif; ?>
                <?php if ($election['department']): ?>
                    <div class="info-item"><span class="info-label">Department:</span> <?= htmlspecialchars($election['department']) ?></div>
                <?php endif; ?>
                <div class="info-item"><span class="info-label">Report Generated:</span> <?= date('F j, Y \a\t h:i A') ?></div>
            </div>
        </div>
        
        <!-- Winner Section -->
        <?php if ($winner_name): ?>
        <div class="winner-section">
            <div class="winner-title">🏆 WINNER 🏆</div>
            <div class="winner-name"><?= htmlspecialchars($winner_name) ?></div>
            <div class="winner-stats"><?= htmlspecialchars($winner_position) ?> • <?= number_format($winner_votes) ?> votes • <?= $total_votes > 0 ? round(($winner_votes/$total_votes)*100, 1) : 0 ?>% of total votes</div>
        </div>
        <?php endif; ?>
        
        <!-- Statistics Summary -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= number_format($election['total_candidates']) ?></div>
                <div class="stat-label">Total Candidates</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format($election['total_votes']) ?></div>
                <div class="stat-label">Total Votes Cast</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format($election['unique_voters']) ?></div>
                <div class="stat-label">Unique Voters</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $election['unique_voters'] > 0 ? round(($election['total_votes'] / $election['unique_voters']), 1) : 0 ?></div>
                <div class="stat-label">Avg. Votes/Voter</div>
            </div>
        </div>
        
        <!-- Detailed Results Table -->
        <h3 style="margin: 30px 0 15px 0;">DETAILED RESULTS</h3>
        <table class="results-table">
            <thead>
                <tr>
                    <th>Candidate Name</th>
                    <th>Position</th>
                    <th class="text-right">Votes Received</th>
                    <th class="text-right">Percentage</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($candidates && $candidates->num_rows > 0):
                    $rank = 1;
                    while($c = $candidates->fetch_assoc()): 
                        $is_winner = ($c['vote_count'] == $winner_votes && $winner_votes > 0);
                ?>
                <tr class="<?= $is_winner ? 'winner-row' : '' ?>">
                    <td><strong><?= htmlspecialchars($c['fullname']) ?></strong> <?= $is_winner ? '🏆' : '' ?></td>
                    <td><?= htmlspecialchars($c['position']) ?></td>
                    <td class="text-right"><?= number_format($c['vote_count']) ?></td>
                    <td class="text-right"><?= round($c['percentage'], 2) ?>%</td>
                </tr>
                <?php 
                        $rank++;
                    endwhile; 
                else:
                ?>
                <tr>
                    <td colspan="4" class="text-center">No candidates found for this election.</td>
                </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2" class="text-right">TOTAL:</th>
                    <th class="text-right"><?= number_format($total_votes) ?></th>
                    <th class="text-right">100%</th>
                </tr>
            </tfoot>
        </table>
        
        <!-- Voting Timeline -->
        <?php if ($timeline && $timeline->num_rows > 0): ?>
        <h3 style="margin: 30px 0 15px 0;">VOTING TIMELINE</h3>
        <table class="turnout-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th class="text-right">Votes Cast</th>
                    <th class="text-right">Unique Voters</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_daily_votes = 0;
                while($t = $timeline->fetch_assoc()): 
                    $total_daily_votes += $t['votes_per_day'];
                ?>
                <tr>
                    <td><?= date('F j, Y', strtotime($t['vote_date'])) ?></td>
                    <td class="text-right"><?= number_format($t['votes_per_day']) ?></td>
                    <td class="text-right"><?= number_format($t['unique_voters_per_day']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
        
        <!-- Faculty Turnout -->
        <?php if ($faculty_stats && $faculty_stats->num_rows > 0): ?>
        <h3 style="margin: 30px 0 15px 0;">VOTER TURNOUT BY FACULTY</h3>
        <table class="turnout-table">
            <thead>
                <tr>
                    <th>Faculty</th>
                    <th class="text-right">Registered</th>
                    <th class="text-right">Voted</th>
                    <th class="text-right">Turnout %</th>
                    <th>Visual</th>
                </tr>
            </thead>
            <tbody>
                <?php while($fs = $faculty_stats->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($fs['faculty']) ?></td>
                    <td class="text-right"><?= number_format($fs['total_students']) ?></td>
                    <td class="text-right"><?= number_format($fs['voted_count']) ?></td>
                    <td class="text-right"><?= round($fs['turnout_percentage'], 1) ?>%</td>
                    <td style="width: 200px;">
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: <?= $fs['turnout_percentage'] ?>%;">
                                <?= round($fs['turnout_percentage'], 1) ?>%
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
        
        <!-- Verification and Signatures -->
        <div class="report-footer">
            <div>
                <div><strong>Election Officer:</strong> ______________________</div>
                <div style="margin-top: 5px;"><strong>Signature:</strong> ______________________</div>
                <div style="margin-top: 5px;"><strong>Date:</strong> ______________________</div>
            </div>
            <div>
                <div><strong>Returning Officer:</strong> ______________________</div>
                <div style="margin-top: 5px;"><strong>Signature:</strong> ______________________</div>
                <div style="margin-top: 5px;"><strong>Date:</strong> ______________________</div>
            </div>
        </div>
        
        <!-- Certification -->
        <div style="margin-top: 30px; text-align: center; font-size: 12px;">
            <p>I hereby certify that these results are true and correct to the best of my knowledge.</p>
            <p>This report was generated electronically on <?= date('F j, Y \a\t h:i A') ?></p>
        </div>
        
        <!-- Page Numbers -->
        <div style="text-align: center; margin-top: 30px; font-size: 10px; color: #666;">
            Official Election Results • Plateau State University Bokkos • Page 1 of 1
        </div>
    </div>
    
    <script>
        // Auto-print dialog (optional - uncomment if you want print dialog to appear automatically)
        // window.onload = function() {
        //     window.print();
        // }
        
        // Close window after printing
        window.onafterprint = function() {
            // Optional: close the window after printing
            // window.close();
        };
    </script>
</body>
</html>