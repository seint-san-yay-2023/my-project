<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/admin_nav.php';

function esc($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* ========================= KPIs ========================= */
$totalPatients = (int)$pdo->query("SELECT COUNT(*) FROM patient")->fetchColumn();
$totalDoctors  = (int)$pdo->query("SELECT COUNT(*) FROM doctor")->fetchColumn();
$totalAppts    = (int)$pdo->query("SELECT COUNT(*) FROM appointment")->fetchColumn();

$pendingDoctors = 0;
try {
  $hasActive = $pdo->query("
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name='auth_user' AND column_name='is_active'
  ")->fetchColumn();
  if ($hasActive) {
    $pendingDoctors = (int)$pdo->query("SELECT COUNT(*) FROM auth_user WHERE role='doctor' AND is_active=0")->fetchColumn();
  }
} catch(Throwable $e){}

/* ================== Appointments per day ================= */
$days = 14;
$stmt = $pdo->prepare("
  SELECT DATE(requested_at) AS d, COUNT(*) AS c
  FROM appointment
  WHERE requested_at >= (CURDATE() - INTERVAL :days DAY)
  GROUP BY d ORDER BY d ASC
");
$stmt->execute([':days'=>$days]);
$map = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$labels = $values = [];
for ($i=$days-1; $i>=0; $i--) {
  $d = date('Y-m-d', strtotime("-$i days"));
  $labels[] = $d;
  $values[] = (int)($map[$d] ?? 0);
}

/* ============== User Growth (stacked area) ============== */
/* We’ll build a date axis (last 90 days) and cumulative series for patient/doctor/admin using created_at */
$growthDays = 90;
$axis = [];
for ($i=$growthDays-1; $i>=0; $i--) $axis[] = date('Y-m-d', strtotime("-$i days"));

function growthSeries(PDO $pdo, string $table, string $col = 'created_at', int $spanDays = 90){
  $q = $pdo->prepare("
    SELECT DATE($col) d, COUNT(*) c
    FROM $table
    WHERE $col >= (CURDATE() - INTERVAL :dd DAY)
    GROUP BY d ORDER BY d
  ");
  $q->execute([':dd'=>$spanDays]);
  return $q->fetchAll(PDO::FETCH_KEY_PAIR); // date => count on that day
}
$gPat = growthSeries($pdo, 'patient', 'created_at', $growthDays);
$gDoc = growthSeries($pdo, 'doctor', 'created_at', $growthDays);
$gAdm = growthSeries($pdo, 'admin',  'created_at', $growthDays);

/* Convert to cumulative aligned arrays */
function cumulativeFromMap(array $axis, array $dailyMap): array {
  $out=[]; $run=0;
  foreach($axis as $d){ $run += (int)($dailyMap[$d] ?? 0); $out[] = $run; }
  return $out;
}
$growthPatients = cumulativeFromMap($axis, $gPat);
$growthDoctors  = cumulativeFromMap($axis, $gDoc);
$growthAdmins   = cumulativeFromMap($axis, $gAdm);

/* =============== Role Mix (donut from auth_user) =============== */
$roleMix = [
  'admin'  => (int)$pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn(),
  'doctor' => (int)$pdo->query("SELECT COUNT(*) FROM doctor")->fetchColumn(),
  'patient'=> (int)$pdo->query("SELECT COUNT(*) FROM patient")->fetchColumn(),
];


/* =============== Patient Demographics =============== */
/* Gender */
$genderCounts = ['Male'=>0,'Female'=>0,'Other'=>0];
$grows = $pdo->query("
  SELECT patient_gender AS g, COUNT(*) c
  FROM patient
  WHERE patient_gender IS NOT NULL AND patient_gender <> ''
  GROUP BY g
")->fetchAll(PDO::FETCH_ASSOC);
foreach($grows as $r){ $genderCounts[$r['g']] = (int)$r['c']; }

/* Nationality (Top 10) */
$natRows = $pdo->query("
  SELECT patient_nationality AS n, COUNT(*) c
  FROM patient
  WHERE patient_nationality IS NOT NULL AND patient_nationality <> ''
  GROUP BY n ORDER BY c DESC LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
$natLabels = array_column($natRows,'n');
$natValues = array_map('intval', array_column($natRows,'c'));

/* Age buckets from patient_dob */
$bucketSql = $pdo->query("
  SELECT
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, patient_dob, CURDATE()) BETWEEN 0 AND 17  THEN 1 ELSE 0 END) AS b0_17,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, patient_dob, CURDATE()) BETWEEN 18 AND 24 THEN 1 ELSE 0 END) AS b18_24,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, patient_dob, CURDATE()) BETWEEN 25 AND 34 THEN 1 ELSE 0 END) AS b25_34,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, patient_dob, CURDATE()) BETWEEN 35 AND 44 THEN 1 ELSE 0 END) AS b35_44,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, patient_dob, CURDATE()) BETWEEN 45 AND 54 THEN 1 ELSE 0 END) AS b45_54,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, patient_dob, CURDATE()) >= 55 THEN 1 ELSE 0 END)           AS b55p
  FROM patient
");
$ageBuckets = $bucketSql->fetch(PDO::FETCH_ASSOC);

/* =============== Lists =============== */
try {
  $recentAppt = $pdo->query("
    SELECT a.appointment_id, a.status, a.requested_at,
           p.patient_name,
           d.doctor_name
    FROM appointment a
    LEFT JOIN patient p       ON p.patient_ID = a.patient_id
    LEFT JOIN schedule_slot s ON s.slot_id = a.slot_id
    LEFT JOIN doctor d        ON d.doctor_ID = s.doctor_id
    ORDER BY a.requested_at DESC LIMIT 6
  ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Throwable $e) {
  $recentAppt = [];
}

$recentPatients = $pdo->query("
  SELECT patient_ID, patient_name, patient_email, updated_at
  FROM patient ORDER BY updated_at DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    :root{ --card-bg:#fff; --ink:#0f172a; --muted:#64748b; --line:#e2e8f0; --brand:#667eea; --brand2:#764ba2; }
    body{ margin:0; background:#f3f4f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color:var(--ink); }
    .container{ padding:26px; max-width:1400px; margin:0 auto; }

    /* KPIs */
    .kpis{ display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:20px; }
    @media (max-width:1100px){ .kpis{ grid-template-columns:repeat(2,1fr);} }
    @media (max-width:640px){ .kpis{ grid-template-columns:1fr; } }
    .kpi{ background:linear-gradient(135deg,var(--brand),var(--brand2)); color:#fff; border-radius:14px; padding:18px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 6px 22px rgba(0,0,0,.08);}
    .kpi .num{ font-size:28px; font-weight:800; }
    .kpi .label{ font-weight:600; opacity:.95; }
    .kpi .icon{ width:48px;height:48px;border-radius:14px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:22px; }

    /* Grid cards */
    .grid{ display:grid; grid-template-columns:repeat(12,1fr); gap:16px; }
    .card{ background:var(--card-bg); border-radius:14px; box-shadow:0 6px 22px rgba(0,0,0,.06); padding:18px; }
    .col-12{ grid-column:1 / -1; } .col-8{ grid-column:span 8; } .col-4{ grid-column:span 4; } .col-6{ grid-column:span 6; }
    @media (max-width:1100px){ .col-8,.col-6,.col-4{ grid-column:1 / -1; } }

    h3{ margin:0 0 10px; color:#334155; }

    /* Chart wrappers (fixed height → no squeeze) */
    .chart-box{ height:380px; }               /* main charts */
    .chart-box-sm{ height:320px; }            /* smaller charts */
    @media (max-width:1000px){ .chart-box{height:320px;} .chart-box-sm{height:280px;} }

    /* Lists */
    .list{ display:flex; flex-direction:column; gap:10px; max-height:320px; overflow:auto; }
    .item{ display:flex; justify-content:space-between; gap:12px; padding:10px 12px; border:1px solid var(--line); border-radius:12px; background:#fff; }
    .item strong{ color:#0f172a; }
    .badge{ display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; border:1px solid var(--line); background:#f8fafc; color:#334155; }
    .b-pending{ background:#fff7ed; border-color:#fed7aa; color:#9a3412; }
    .b-confirmed{ background:#ecfeff; border-color:#a5f3fc; color:#155e75; }
    .b-completed{ background:#ecfdf5; border-color:#bbf7d0; color:#065f46; }
    .b-cancelled{ background:#f1f5f9; border-color:#cbd5e1; color:#334155; }
  </style>
</head>
<body>
  <?php admin_nav('Dashboard'); ?>

  <div class="container">

    <!-- KPIs -->
    <div class="kpis">
      <div class="kpi"><div><div class="label">Patients</div><div class="num"><?= esc($totalPatients) ?></div></div><div class="icon">🧑‍🤝‍🧑</div></div>
      <div class="kpi"><div><div class="label">Doctors</div><div class="num"><?= esc($totalDoctors) ?></div></div><div class="icon">🩺</div></div>
      <div class="kpi"><div><div class="label">Appointments</div><div class="num"><?= esc($totalAppts) ?></div></div><div class="icon">📅</div></div>
      <div class="kpi"><div><div class="label">Pending Doctor Approvals</div><div class="num"><?= esc($pendingDoctors) ?></div></div><div class="icon">✅</div></div>
    </div>

    <!-- Row: Growth + Role Mix -->
    <div class="grid">
      <div class="card col-8">
        <h3>User Growth (Last 90 Days)</h3>
        <div class="chart-box"><canvas id="growthChart"></canvas></div>
      </div>
      <div class="card col-4">
        <h3>Current Role Mix</h3>
        <div class="chart-box-sm"><canvas id="roleChart"></canvas></div>
      </div>

      <!-- Appointment trend -->
      <div class="card col-12">
        <h3>Appointments per Day (Last 14 Days)</h3>
        <div class="chart-box-sm"><canvas id="dailyChart"></canvas></div>
      </div>

      <!-- Demographics -->
      <div class="card col-4">
        <h3>Patient Gender</h3>
        <div class="chart-box-sm"><canvas id="genderChart"></canvas></div>
      </div>
     <!--<div class="card col-4">
        <h3>Top Nationalities (Patients)</h3>
        <div class="chart-box-sm"><canvas id="natChart"></canvas></div>
      </div>-->
      <div class="card col-4">
        <h3>Age Distribution (Patients)</h3>
        <div class="chart-box-sm"><canvas id="ageChart"></canvas></div>
      </div>

      <!-- Lists -->
      <div class="card col-6">
        <h3>Recent Appointments</h3>
        <div class="list">
          <?php if (!$recentAppt): ?>
            <div class="item"><strong>No recent appointments</strong></div>
          <?php else: foreach ($recentAppt as $a):
            $status = strtolower($a['status'] ?? '');
            $cls = 'badge';
            if ($status==='pending')   $cls .= ' b-pending';
            if ($status==='confirmed') $cls .= ' b-confirmed';
            if ($status==='completed') $cls .= ' b-completed';
            if ($status==='cancelled') $cls .= ' b-cancelled';
          ?>
            <div class="item">
              <div>
                <strong><?= esc($a['patient_name'] ?? 'Unknown') ?></strong>
                <?php if (!empty($a['doctor_name'])): ?> → <strong><?= esc($a['doctor_name']) ?></strong><?php endif; ?>
                <div style="font-size:12px;color:#64748b;"><?= esc(substr($a['requested_at'],0,16)) ?></div>
              </div>
              <span class="<?= esc($cls) ?>"><?= esc($a['status']) ?></span>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <div class="card col-6">
        <h3>Recently Registered Patients</h3>
        <div class="list">
          <?php if (!$recentPatients): ?>
            <div class="item"><strong>No new patients</strong></div>
          <?php else: foreach ($recentPatients as $p): ?>
            <div class="item">
              <div>
                <strong><?= esc($p['patient_name']) ?></strong>
                <div style="font-size:12px;color:#64748b;"><?= esc($p['patient_email']) ?></div>
              </div>
              <div style="font-size:12px;color:#94a3b8;"><?= esc(substr($p['updated_at'] ?? '',0,16)) ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script>
    const axisDays   = <?= json_encode($axis) ?>;
    const growPat    = <?= json_encode($growthPatients) ?>;
    const growDoc    = <?= json_encode($growthDoctors) ?>;
    const growAdm    = <?= json_encode($growthAdmins) ?>;

    const roleLabels = ['Admin','Doctor','Patient'];
    const roleValues = [<?= (int)$roleMix['admin'] ?>, <?= (int)$roleMix['doctor'] ?>, <?= (int)$roleMix['patient'] ?>];

    const dailyLabels = <?= json_encode($labels) ?>;
    const dailyData   = <?= json_encode($values) ?>;

    const genderLabels = ['Male','Female','Other'];
    const genderValues = [<?= (int)$genderCounts['Male'] ?>, <?= (int)$genderCounts['Female'] ?>, <?= (int)$genderCounts['Other'] ?>];

 /*   const natLabels = <?= json_encode($natLabels) ?>;
    const natValues = <?= json_encode($natValues) ?>;*/

    const ageLabels = ['0–17','18–24','25–34','35–44','45–54','55+'];
    const ageValues = [
      <?= (int)$ageBuckets['b0_17'] ?>, <?= (int)$ageBuckets['b18_24'] ?>,
      <?= (int)$ageBuckets['b25_34'] ?>, <?= (int)$ageBuckets['b35_44'] ?>,
      <?= (int)$ageBuckets['b45_54'] ?>, <?= (int)$ageBuckets['b55p'] ?>
    ];

    // Common options to prevent squeezing
    const noSqueeze = {
      responsive:true,
      maintainAspectRatio:false,
      plugins:{ legend:{ position:'top' } },
      scales:{
        x:{ ticks:{ autoSkip:true, maxTicksLimit:8 } },
        y:{ beginAtZero:true, ticks:{ precision:0 } }
      }
    };

    // Growth (stacked area)
    new Chart(document.getElementById('growthChart'), {
      type:'line',
      data:{
        labels: axisDays,
        datasets:[
          {label:'Patients', data:growPat, borderColor:'#667eea', backgroundColor:'rgba(102,126,234,.22)', fill:true, tension:.3, pointRadius:0, stack:'x'},
          {label:'Doctors',  data:growDoc, borderColor:'#22c55e', backgroundColor:'rgba(34,197,94,.22)',  fill:true, tension:.3, pointRadius:0, stack:'x'},
          {label:'Admins',   data:growAdm, borderColor:'#f59e0b', backgroundColor:'rgba(245,158,11,.22)', fill:true, tension:.3, pointRadius:0, stack:'x'},
        ]
      },
      options: {
        ...noSqueeze,
        scales:{ x:noSqueeze.scales.x, y:{ beginAtZero:true, stacked:true, ticks:{ precision:0 } } },
        plugins:{ legend:{ position:'top' } }
      }
    });

    // Role mix (donut)
    new Chart(document.getElementById('roleChart'), {
      type:'doughnut',
      data:{
        labels: roleLabels,
        datasets:[{ data: roleValues, backgroundColor:['#f59e0b','#22c55e','#667eea'] }]
      },
      options:{
        responsive:true, maintainAspectRatio:false,
        plugins:{ legend:{ position:'bottom' } },
        cutout:'55%'
      }
    });


    // Appointments per day (bar is clearer for low counts)
    new Chart(document.getElementById('dailyChart'), {
      type:'bar',
      data:{ labels: dailyLabels, datasets:[{ label:'Appointments', data: dailyData, backgroundColor:'rgba(102,126,234,.6)' }] },
      options: noSqueeze
    });

    // Demographics
    new Chart(document.getElementById('genderChart'), {
      type:'bar', data:{ labels:genderLabels, datasets:[{ label:'Patients', data:genderValues, backgroundColor:['#60a5fa','#f472b6','#94a3b8'] }] },
      options: { ...noSqueeze, scales:{ x:{ grid:{display:false}}, y:{ beginAtZero:true, ticks:{precision:0}} } }
    });

   /* new Chart(document.getElementById('natChart'), {
      type:'bar',
      data:{ labels:natLabels, datasets:[{ label:'Patients', data:natValues, backgroundColor:'#22c55e' }] },
      options:{ ...noSqueeze, scales:{ x:{ ticks:{ autoSkip:false, maxRotation:45, minRotation:0 }}, y:{ beginAtZero:true, ticks:{precision:0}} } }
    });
*/
    new Chart(document.getElementById('ageChart'), {
      type:'bar',
      data:{ labels:ageLabels, datasets:[{ label:'Patients', data:ageValues, backgroundColor:'#f59e0b' }] },
      options:noSqueeze
    });
  </script>
</body>
</html>
