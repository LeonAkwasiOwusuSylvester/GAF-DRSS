<?php
session_start();
include 'config/db_connect.php';

$status_result = null;
$error = null;

// ==================================================
// 1. Login & Track Applicant via Voucher Serial + PIN
// ==================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['serial_no']) && isset($_POST['pin_code'])) {

    // Sanitize inputs
    $serial_input = $conn->real_escape_string(trim($_POST['serial_no']));
    $pin_input = $conn->real_escape_string(trim($_POST['pin_code']));

    // Allow vouchers that are "Used" AND linked to applicant_id
    $v_sql = "
        SELECT * FROM vouchers 
        WHERE serial_number = '$serial_input'
          AND pin_code = '$pin_input'
          AND applicant_id IS NOT NULL
        LIMIT 1
    ";
    $v_result = $conn->query($v_sql);

    if ($v_result && $v_result->num_rows > 0) {
        $voucher = $v_result->fetch_assoc();
        $app_id = $voucher['applicant_id'];

        // Fetch applicant info
        $a_sql = "SELECT * FROM applicants WHERE applicant_id = '$app_id' LIMIT 1";
        $a_result = $conn->query($a_sql);

        if ($a_result && $a_result->num_rows > 0) {
            $app = $a_result->fetch_assoc();

            // Determine final status
            $final_status = 'Disqualified';
            if (in_array($app['application_status'], ['Qualified', 'Approved']) && ($app['medical_status'] ?? '') === 'Fit') {
                $final_status = 'Qualified';
            }

            // Fallback for passport image if the column doesn't exist or is empty
            $passport_img = !empty($app['passport_path']) ? $app['passport_path'] : 'assets/img/placeholder.jpg';

            $status_result = [
                'applicant_id'       => $app['applicant_id'],
                'first_name'         => $app['first_name'],
                'last_name'          => $app['last_name'],
                'ghana_card_number'  => $app['ghana_card'],
                'phone_number'       => $app['phone_number'],
                'branch_choice'      => $app['branch_choice'] ?? 'N/A',
                'screening_center'   => $app['screening_center'] ?? 'Pending Allocation',
                'screening_date'     => $app['screening_date'] ?? 'Pending Date',
                'application_status' => $app['application_status'],
                'medical_status'     => $app['medical_status'] ?? 'Pending',
                'final_status'       => $final_status,
                'passport_path'      => $passport_img
            ];

        } else {
            $error = "Applicant record not found for this voucher. Please contact support.";
        }
    } else {
        $error = "Access Denied: Invalid Serial Number/PIN or voucher not linked.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Tracking | GAF-DRSS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { 
            --gaf-olive: #3d4621; 
            --gaf-gold: #d4af37; 
            --gaf-dark: #1a1a1a;
        }
        body { 
            background-color: #e9ecef; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        .track-wrapper {
            max-width: 800px;
            margin: 50px auto;
        }
        .track-card { 
            border-radius: 8px; 
            overflow: hidden; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.15); 
            border: none;
            background: #fff;
        }
        .track-header { 
            background: var(--gaf-dark); 
            color: white; 
            padding: 30px 20px; 
            border-bottom: 6px solid var(--gaf-gold); 
            text-align: center; 
            position: relative;
        }
        .track-header img {
            width: 70px;
            margin-bottom: 15px;
        }
        .track-header h3 {
            font-family: 'Times New Roman', Times, serif;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        
        /* Profile Section */
        .profile-section {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .passport-img {
            width: 140px;
            height: 160px;
            object-fit: cover;
            border: 4px solid var(--gaf-olive);
            border-radius: 4px;
            background: #fff;
        }
        .info-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6c757d;
            font-weight: 700;
            margin-bottom: 2px;
        }
        .info-value {
            font-size: 1.1rem;
            color: var(--gaf-dark);
            font-weight: 600;
            border-bottom: 1px dotted #ccc;
            padding-bottom: 4px;
            margin-bottom: 10px;
        }

        /* Stepper */
        .stepper { 
            display: flex; 
            justify-content: space-between; 
            position: relative; 
            margin: 40px 20px; 
        }
        .stepper::before { 
            content: ""; 
            position: absolute; 
            top: 20px; 
            left: 0; 
            width: 100%; 
            height: 3px; 
            background: #e9ecef; 
            z-index: 1; 
        }
        .step { 
            position: relative; 
            z-index: 2; 
            text-align: center; 
            width: 33.33%; 
        }
        .step-icon { 
            width: 44px; 
            height: 44px; 
            border-radius: 50%; 
            background: #e9ecef; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            margin: 0 auto 10px; 
            font-size: 18px; 
            color: #adb5bd; 
            border: 4px solid #fff;
            transition: 0.3s;
        }
        .step.completed .step-icon { background: #198754; color: white; }
        .step.active .step-icon { background: var(--gaf-gold); color: white; box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.2); }
        .step.failed .step-icon { background: #dc3545; color: white; }
        .step-label { font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }

        .btn-official {
            background-color: var(--gaf-olive);
            color: white;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 12px;
            border-radius: 4px;
            border: none;
            transition: 0.3s;
        }
        .btn-official:hover {
            background-color: var(--gaf-dark);
            color: var(--gaf-gold);
        }
    </style>
</head>
<body>

<div class="container track-wrapper">
    <div class="card track-card">
        <div class="track-header">
            <img src="assets/img/GAFB.jpg" alt="GAF Logo">
            <h3 class="fw-bold text-uppercase">Recruitment Status Portal</h3>
            <p class="small mb-0 text-white-50 text-uppercase tracking-wide">Digital Recruitment Support System</p>
        </div>
        
        <div class="card-body p-4 p-md-5">

            <?php if (!$status_result): ?>
                <div class="text-center mb-4">
                    <p class="text-muted fw-bold">ENTER CLEARANCE CREDENTIALS</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger py-3 small text-center fw-bold border-0 bg-danger text-white">
                        <i class="fas fa-shield-alt me-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="px-md-4">
                    <div class="mb-4 text-start">
                        <label class="info-label">Voucher Serial Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-barcode"></i></span>
                            <input type="text" name="serial_no" class="form-control form-control-lg text-center fw-bold text-uppercase" placeholder="GAF-26-XXXXXX" required>
                        </div>
                    </div>
                    <div class="mb-4 text-start">
                        <label class="info-label">Voucher PIN</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-key"></i></span>
                            <input type="password" name="pin_code" class="form-control form-control-lg text-center fw-bold" placeholder="••••••••" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-official w-100 mt-2">
                        AUTHENTICATE & TRACK <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                    <div class="text-center mt-4">
                        <a href="index.php" class="text-decoration-none text-muted fw-bold small"><i class="fas fa-arrow-left me-1"></i> Return to Main Portal</a>
                    </div>
                </form>

            <?php else: ?>
                <div class="profile-section shadow-sm">
                    <div class="row align-items-center">
                        <div class="col-sm-4 text-center mb-3 mb-sm-0 border-end">
                            <img src="<?= $status_result['passport_path'] ?>" class="passport-img shadow-sm" alt="Applicant Photo">
                            <div class="mt-2 text-muted fw-bold small text-uppercase">ID: <?= $status_result['applicant_id'] ?></div>
                        </div>
                        <div class="col-sm-8 ps-sm-4">
                            <div class="row">
                                <div class="col-12 mb-2">
                                    <div class="info-label">Full Name</div>
                                    <div class="info-value text-uppercase fs-5"><?= $status_result['first_name'] . " " . $status_result['last_name'] ?></div>
                                </div>
                                <div class="col-6">
                                    <div class="info-label">National ID (Ghana Card)</div>
                                    <div class="info-value"><?= $status_result['ghana_card_number'] ?></div>
                                </div>
                                <div class="col-6">
                                    <div class="info-label">Contact Number</div>
                                    <div class="info-value">+233 <?= $status_result['phone_number'] ?></div>
                                </div>
                                <div class="col-6">
                                    <div class="info-label">Service Branch</div>
                                    <div class="info-value text-uppercase text-primary"><?= $status_result['branch_choice'] ?></div>
                                </div>
                                <div class="col-6">
                                    <div class="info-label">Screening Center</div>
                                    <div class="info-value text-uppercase"><?= $status_result['screening_center'] ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="stepper">
                    <div class="step completed">
                        <div class="step-icon"><i class="fas fa-file-signature"></i></div>
                        <div class="step-label text-success">Submitted</div>
                    </div>

                    <?php
                        $step2_class = in_array($status_result['application_status'], ['Qualified','Approved']) ? 'completed' : 'active';
                        $step3_class = ($status_result['final_status'] == 'Qualified') ? 'completed' : (($status_result['final_status'] == 'Disqualified') ? 'failed' : 'active');
                    ?>
                    <div class="step <?= $step2_class ?>">
                        <div class="step-icon"><i class="fas fa-search"></i></div>
                        <div class="step-label <?= ($step2_class=='active')?'text-warning':'text-success' ?>">Vetting</div>
                    </div>

                    <div class="step <?= $step3_class ?>">
                        <div class="step-icon">
                            <i class="fas <?= ($step3_class=='completed')?'fa-check':($step3_class=='failed'?'fa-times':'fa-hourglass-half') ?>"></i>
                        </div>
                        <div class="step-label <?= ($step3_class=='completed')?'text-success':($step3_class=='failed'?'text-danger':'text-muted') ?>">Decision</div>
                    </div>
                </div>

                <?php if ($status_result['final_status'] == 'Qualified'): ?>
                    <div class="alert alert-success border-0 shadow py-4 mb-4 text-center">
                        <h4 class="fw-bold mb-2"><i class="fas fa-check-circle me-2"></i> APPLICATION QUALIFIED</h4>
                        <p class="mb-0">You have passed the initial vetting requirements. Please await further instructions regarding your screening schedule.</p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger border-0 shadow py-4 mb-4 text-center">
                        <h4 class="fw-bold mb-2"><i class="fas fa-times-circle me-2"></i> APPLICATION DISQUALIFIED</h4>
                        <p class="mb-0">Unfortunately, your application did not meet the minimum requirements for enlistment at this time.</p>
                    </div>
                <?php endif; ?>

                <div class="text-center mt-4 border-top pt-4">
                    <a href="track_progress.php" class="btn btn-outline-dark fw-bold"><i class="fas fa-redo-alt me-2"></i> Track Another Application</a>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>