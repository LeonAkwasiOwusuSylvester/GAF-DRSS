<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entry Requirements | GAF Recruitment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { 
            --gaf-olive: #3d4621; 
            --gaf-olive-dark: #2a3116;
            --gaf-gold: #d4af37; 
            --bg-light: #f4f6f9;
        }
        body { 
            background: var(--bg-light); 
            font-family: 'Segoe UI', system-ui, sans-serif; 
        }
        
        /* Upgraded Header */
        .req-header { 
            background: linear-gradient(135deg, var(--gaf-olive), var(--gaf-olive-dark)); 
            color: white; 
            padding: 50px 0 40px; 
            border-bottom: 6px solid var(--gaf-gold); 
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .req-header img {
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
            margin-bottom: 15px;
        }
        .header-title {
            letter-spacing: 2px;
            font-weight: 800;
        }

        /* Upgraded Cards */
        .req-card { 
            border: none; 
            border-radius: 12px; 
            box-shadow: 0 8px 20px rgba(0,0,0,0.06); 
            margin-bottom: 20px; 
            border-top: 4px solid var(--gaf-gold);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        .req-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.1);
        }
        
        /* Icon Styling */
        .icon-circle { 
            background: rgba(61, 70, 33, 0.08); 
            width: 70px; 
            height: 70px; 
            border-radius: 50%; 
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .icon-circle i {
            color: var(--gaf-olive); 
            font-size: 1.8rem;
        }

        /* Education Section */
        .edu-box {
            background: #fff;
            border-left: 4px solid var(--gaf-olive);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.03);
            margin-bottom: 15px;
        }
        .warning-banner {
            background: rgba(212, 175, 55, 0.15);
            color: #856404;
            border: 1px solid rgba(212, 175, 55, 0.4);
            border-radius: 8px;
            padding: 15px;
            font-weight: 600;
        }

        .btn-return {
            background-color: var(--gaf-olive);
            color: white;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 12px 30px;
            transition: 0.3s;
        }
        .btn-return:hover {
            background-color: var(--gaf-olive-dark);
            color: var(--gaf-gold);
        }
    </style>
</head>
<body>

<div class="req-header text-center">
    <img src="assets/img/GAFT.png" width="90" alt="GAF Logo">
    <div class="container">
        <h2 class="header-title">GENERAL ENTRY REQUIREMENTS</h2>
        <p class="mb-0 text-white-50">Please review these mandatory criteria before proceeding with your application.</p>
    </div>
</div>

<div class="container my-5">
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card req-card p-4 text-center">
                <div class="icon-circle"><i class="fas fa-flag"></i></div>
                <h5 class="fw-bold text-uppercase">Nationality</h5>
                <p class="text-muted small mb-0">Must be a Ghanaian citizen by birth. A valid Ghana Card (NIA) is strictly required for verification.</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card req-card p-4 text-center">
                <div class="icon-circle"><i class="fas fa-calendar-alt"></i></div>
                <h5 class="fw-bold text-uppercase">Age Limit</h5>
                <p class="text-muted small mb-0"><strong>Regular:</strong> 18 to 26 years.<br><strong>Professionals:</strong> Up to 30 years at the time of application.</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card req-card p-4 text-center">
                <div class="icon-circle"><i class="fas fa-ruler-vertical"></i></div>
                <h5 class="fw-bold text-uppercase">Minimum Height</h5>
                <p class="text-muted small mb-0"><strong>Males:</strong> 1.68m (5'6") minimum.<br><strong>Females:</strong> 1.60m (5'3") minimum.</p>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
        <div class="d-flex align-items-center mb-4 border-bottom pb-3">
            <i class="fas fa-graduation-cap fs-3 text-secondary me-3"></i>
            <h4 class="fw-bold mb-0">Educational Qualifications</h4>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="edu-box h-100">
                    <h6 class="fw-bold text-uppercase mb-2 text-dark">Basic Education Certificate (BECE)</h6>
                    <p class="small text-muted mb-0">Minimum of six (6) passes including Core English and Core Mathematics.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="edu-box h-100">
                    <h6 class="fw-bold text-uppercase mb-2 text-dark">Senior High School (WASSCE/SSCE)</h6>
                    <p class="small text-muted mb-0">Six (6) passes (A1-C6) including Core English, Core Mathematics, and Core Science.</p>
                </div>
            </div>
        </div>

        <div class="warning-banner text-center mt-4">
            <i class="fas fa-exclamation-triangle me-2"></i> Note: No pending results will be accepted. You must have your final certificates.
        </div>
        
        <div class="mt-5 text-center">
            <a href="index.php" class="btn btn-return rounded-pill shadow-sm">
                <i class="fas fa-arrow-left me-2"></i> I UNDERSTAND, GO BACK
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>