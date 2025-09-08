<?php
include __DIR__.'/../partials/header.php';

$uid   = $_SESSION['user']['id']   ?? null;
$urole = $_SESSION['user']['role'] ?? null;

$note = $err = "";

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_review'])) {
  if (!$uid || $urole!=='user') {
    $err = 'Please log in as a user to submit a review.';
  } else {
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if ($rating < 1 || $rating > 5) {
      $err = 'Please select a rating from 1 to 5 stars.';
    } else {
      $chk = $conn->prepare("SELECT id FROM reviews WHERE user_id=? LIMIT 1");
      $chk->bind_param("i", $uid); $chk->execute();
      $rid = ($chk->get_result()->fetch_assoc()['id'] ?? null);

      if ($rid) {
        $up = $conn->prepare("UPDATE reviews SET rating=?, comment=?, created_at=NOW() WHERE id=?");
        $up->bind_param("isi", $rating, $comment, $rid);
        $up->execute();
        $note = 'Your review was updated.';
      } else {
        $ins = $conn->prepare("INSERT INTO reviews(user_id, rating, comment) VALUES (?,?,?)");
        $ins->bind_param("iis", $uid, $rating, $comment);
        $ins->execute();
        $note = 'Thanks! Your review was submitted.';
      }
    }
  }
}

$myRating = 0; $myComment = '';
if ($uid) {
  $me = $conn->prepare("SELECT rating, comment FROM reviews WHERE user_id=? LIMIT 1");
  $me->bind_param("i",$uid); $me->execute();
  if ($row = $me->get_result()->fetch_assoc()) {
    $myRating  = (int)$row['rating'];
    $myComment = (string)($row['comment'] ?? '');
  }
}

$agg = $conn->query("SELECT ROUND(AVG(rating),2) AS avg_rating, COUNT(*) AS cnt FROM reviews")->fetch_assoc();
$avg = (float)($agg['avg_rating'] ?? 0.0);
$cnt = (int)($agg['cnt'] ?? 0);

$list = $conn->query("
  SELECT r.rating, r.comment, r.created_at, COALESCE(u.name,'User') AS uname
  FROM reviews r LEFT JOIN users u ON u.id=r.user_id
  ORDER BY r.created_at DESC LIMIT 25
");
?>
<h3 class="mb-4">Reviews</h3>

<?php if ($note): ?><div class="alert alert-success"><?=$note?></div><?php endif; ?>
<?php if ($err):  ?><div class="alert alert-danger"><?=$err?></div><?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card card-soft h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="fs-1 fw-bold"><?=number_format($avg,2)?></div>
            <div class="text-muted">Average rating</div>
          </div>
          <div class="text-warning fs-3">
            <?php
              $full = floor($avg);
              $half = ($avg - $full) >= 0.5 ? 1 : 0;
              for ($i=1;$i<=5;$i++){
                if ($i <= $full)       echo '<i class="bi bi-star-fill"></i>';
                elseif ($half && $i==$full+1) echo '<i class="bi bi-star-half"></i>';
                else                    echo '<i class="bi bi-star"></i>';
              }
            ?>
          </div>
        </div>
        <div class="mt-2 text-muted small"><?=$cnt?> review<?=$cnt==1?'':'s'?></div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card card-soft">
      <div class="card-body">
        <h5 class="mb-3">Leave a review</h5>

        <?php if (!$uid || $urole!=='user'): ?>
          <div class="alert alert-info mb-0">
            Please <a href="/OneTapMed/auth/login.php" class="alert-link">log in</a> as a user to rate and review.
          </div>
        <?php else: ?>
          <form method="post" class="d-grid gap-3">
            <div>
              <label class="form-label d-block">Your rating</label>
              <div id="starWrap" class="d-flex gap-2 align-items-center">
                <?php for ($i=1;$i<=5;$i++): ?>
                  <button type="button" class="btn p-0 border-0 bg-transparent rate-star" data-value="<?=$i?>" aria-label="<?=$i?> star">
                    <i class="bi <?= $i <= $myRating ? 'bi-star-fill text-warning' : 'bi-star' ?> fs-2"></i>
                  </button>
                <?php endfor; ?>
              </div>
              <input type="hidden" name="rating" id="ratingInput" value="<?=$myRating?>">
              <div class="form-text">Click a star (1–5). You can update later.</div>
            </div>

            <div>
              <label class="form-label">Comment (optional)</label>
              <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience..."><?=htmlspecialchars($myComment)?></textarea>
            </div>

            <div>
              <button class="btn btn-primary" name="save_review">Submit</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card card-soft mt-4">
  <div class="card-body">
    <h5 class="mb-3">Recent reviews</h5>
    <?php if ($cnt===0): ?>
      <div class="text-muted">No reviews yet.</div>
    <?php else: ?>
      <div class="list-group list-group-flush">
        <?php while($r=$list->fetch_assoc()): ?>
          <div class="list-group-item px-0">
            <div class="d-flex justify-content-between">
              <div class="fw-semibold"><?=htmlspecialchars($r['uname'])?></div>
              <div class="small text-muted"><?=htmlspecialchars($r['created_at'])?></div>
            </div>
            <div class="text-warning">
              <?php
                $rt=(int)$r['rating'];
                for($i=1;$i<=5;$i++){
                  echo $i<=$rt ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                }
              ?>
            </div>
            <?php if (!empty($r['comment'])): ?>
              <div class="mt-1"><?=nl2br(htmlspecialchars($r['comment']))?></div>
            <?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
(function(){
  const wrap  = document.getElementById('starWrap');
  if (!wrap) return; 
  const input = document.getElementById('ratingInput');
  const buttons = Array.from(wrap.querySelectorAll('.rate-star'));
  const icons   = buttons.map(b => b.querySelector('i'));

  const paint = (n) => {
    icons.forEach((ic, idx) => {
      const on = (idx < n);
      ic.classList.toggle('bi-star-fill', on);
      ic.classList.toggle('bi-star', !on);
      ic.classList.toggle('text-warning', on);
    });
  };

  paint(parseInt(input.value || '0', 10));

  buttons.forEach(btn => {
    btn.addEventListener('click', () => {
      const v = parseInt(btn.dataset.value, 10);
      input.value = v;
      paint(v);
    });
    btn.addEventListener('mouseenter', () => paint(parseInt(btn.dataset.value, 10)));
    btn.addEventListener('mouseleave', () => paint(parseInt(input.value || '0', 10)));
  });
})();
</script>

<?php include __DIR__.'/../partials/footer.php'; ?>
