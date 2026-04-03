<?php
session_start();
include 'config/db_connect.php';

// SECURITY GATE: Ensure applicant is authenticated and qualified
if (!isset($_SESSION['applicant_authenticated']) || !isset($_SESSION['applicant_id'])) {
    header("Location: apply_step4.php?error=missing_review");
    exit();
}

// Redirect if they were somehow disqualified but reached here
if (isset($_SESSION['application_status']) && $_SESSION['application_status'] !== 'Qualified') {
    header("Location: summary_final.php");
    exit();
}

$error = "";
$today = date('Y-m-d');
$threeMonthLater = date('Y-m-d', strtotime('+3 month'));

// Process Booking Submission
if (isset($_POST['book_slot'])) {
    $center = $conn->real_escape_string($_POST['center']);
    $bDate = $conn->real_escape_string($_POST['screen_date']);
    $app_id = $_SESSION['applicant_id'];
    
    $_SESSION['screening_center'] = $center;
    $_SESSION['screening_date'] = $bDate;
    
    // Update the permanent database record
    $sql = "UPDATE applicants SET 
            screening_center = '$center', 
            screening_date = '$bDate' 
            WHERE applicant_id = '$app_id'";
    
    if ($conn->query($sql)) {
        header("Location: summary_form.php");
        exit();
    } else {
        $error = "System Error: Could not finalize booking. " . $conn->error;
    }
}

$regions = [
    "Greater Accra" => "Burma Camp, Liberation Barracks (Accra)",
    "Ashanti" => "4BN Military Barracks, Uaddara (Kumasi)",
    "Northern" => "Kamina Barracks, 6BN (Tamale)",
    "Western" => "2BN Military Barracks, Myohaung (Takoradi)",
    "Volta" => "66 Artillery Regiment (Ho)",
    "Eastern" => "1st Infantry Battalion (Michel Camp/Tema-Koforidua)",
    "Central" => "603rd Coast Guard Unit (Cape Coast)",
    "Bono" => "3BN Military Barracks (Sunyani)",
    "Upper East" => "11BN Military Barracks (Bolgatanga)",
    "Upper West" => "10BN Military Barracks (Wa)",
    "Bono East" => "Landmark Police Regional HQ (Techiman)",
    "Ahafo" => "Landmark Regional Admin Block (Goaso)",
    "Oti" => "Landmark Regional Police Command (Dambai)",
    "North East" => "Landmark Regional Admin Post (Nalerigu)",
    "Savannah" => "Landmark Regional Command (Damongo)",
    "Western North" => "Landmark Regional Admin Block (Wiawso)"
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Step 5: Screening Booking | GAF-DRSS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { 
            --gaf-olive: #3d4621; 
            --gaf-olive-dark: #2a3116;
            --gaf-gold: #d4af37; 
            --gaf-gold-light: #fcf8ee;
        }
        body { 
            background-color: #f0f2f5; 
            font-family: 'Segoe UI', system-ui, sans-serif; 
        }
        .booking-wrapper { 
            max-width: 750px; 
            margin: 40px auto; 
            padding: 0 15px;
        }
        .card-custom { 
            border: none; 
            border-radius: 12px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.08); 
            overflow: hidden; 
            background: #ffffff;
        }
        .card-header-custom { 
            background: var(--gaf-olive); 
            color: white; 
            padding: 35px 20px 25px; 
            text-align: center; 
            border-bottom: 5px solid var(--gaf-gold); 
        }
        .card-header-custom img { 
            width: 75px; 
            border-radius: 50%; 
            border: 2px solid var(--gaf-gold); 
            margin-bottom: 15px; 
            background: white; 
            padding: 3px;
        }
        .step-indicator { 
            display: inline-block; 
            background: rgba(255,255,255,0.15); 
            padding: 6px 16px; 
            border-radius: 20px; 
            font-size: 0.75rem; 
            font-weight: 700; 
            letter-spacing: 1.5px; 
            margin-bottom: 15px; 
            text-transform: uppercase;
        }
        .instruction-box { 
            background-color: var(--gaf-gold-light); 
            border-left: 4px solid var(--gaf-gold); 
            border-radius: 6px; 
            padding: 16px 20px; 
            display: flex; 
            gap: 15px; 
            align-items: flex-start;
        }
        .instruction-icon { 
            color: var(--gaf-gold); 
            font-size: 1.4rem; 
            margin-top: 2px;
        }
        .form-label { 
            font-weight: 600; 
            color: #495057; 
            font-size: 0.85rem; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
        }
        .input-group-text { 
            background-color: #f8f9fa; 
            color: var(--gaf-olive); 
            border-right: none; 
        }
        .form-control, .form-select { 
            border-left: none; 
            box-shadow: none !important; 
            padding: 12px 15px;
            border-color: #dee2e6; 
        }
        .form-control:focus, .form-select:focus { 
            border-color: var(--gaf-gold); 
        }
        .input-group:focus-within .input-group-text, 
        .input-group:focus-within .form-control, 
        .input-group:focus-within .form-select { 
            border-color: var(--gaf-gold); 
        }
        .btn-gaf { 
            background-color: var(--gaf-olive); 
            color: white; 
            padding: 15px 20px; 
            font-weight: 700; 
            letter-spacing: 1px; 
            border: none;
            transition: 0.3s ease; 
        }
        .btn-gaf:hover { 
            background-color: var(--gaf-olive-dark); 
            color: var(--gaf-gold); 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(61, 70, 33, 0.2); 
        }
    </style>
</head>
<body>

<div class="booking-wrapper">
    <div class="card-custom">
        
        <div class="card-header-custom">
            <div class="step-indicator">Step 5 of 5: Finalization</div><br>
            <img src="assets/img/GAFB.jpg" alt="GAF Logo">
            <h3 class="fw-bold text-uppercase mb-1">Screening Booking</h3>
            <p class="mb-0 small" style="opacity: 0.9;">Ghana Armed Forces DRSS</p>
        </div>

        <div class="card-body p-4 p-md-5">
            
            <div class="instruction-box mb-4 shadow-sm">
                <i class="fas fa-info-circle instruction-icon"></i>
                <div>
                    <h6 class="fw-bold mb-1 text-dark">Reporting Instructions</h6>
                    <p class="small text-muted mb-0">Select your preferred location and date below. You must report to your chosen screening center exactly at <strong>06:00 GMT</strong> on your selected date.</p>
                </div>
            </div>

            <?php if(!empty($error)): ?>
                <div class="alert alert-danger py-3 small fw-bold text-center border-0 shadow-sm">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-4">
                    <div class="col-12">
                        <label class="form-label">Regional Screening Center</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-map-marked-alt"></i></span>
                            <select name="center" class="form-select" required>
                                <option value="" selected disabled>-- Select a reporting center --</option>
                                <?php foreach($regions as $reg => $landmark): ?>
                                    <option value="<?php echo htmlspecialchars($landmark); ?>">
                                        <?php echo htmlspecialchars($reg); ?> &mdash; <?php echo htmlspecialchars($landmark); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Preferred Screening Date</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                            <input type="date" name="screen_date" class="form-control" 
                                   min="<?php echo $today; ?>" 
                                   max="<?php echo $ThreeMonthLater; ?>" required>
                        </div>
                        <div class="form-text mt-2 small text-muted">
                            <i class="fas fa-clock me-1"></i> The system currently accepts bookings between <strong><?php echo $today; ?></strong> and <strong><?php echo $threeMonthLater; ?></strong>.
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <button type="submit" name="book_slot" class="btn btn-gaf w-100 rounded-pill text-uppercase">
                        Confirm & Generate Summary Form <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>