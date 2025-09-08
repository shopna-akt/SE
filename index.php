<?php include __DIR__ . '/partials/header.php'; ?>
<div class="homepage-wrapper">
  <div class="card hero p-4 p-md-5 mb-4">
    <h2 class="fw-extrabold mb-2">Safe medicine, right to your home</h2>
    <p class="mb-4 opacity-75">Welcome to OneTapMed. Choose your portal to continue.</p>
    <div class="d-flex flex-wrap gap-3">
      <a href="/OneTapMed/auth/login.php?role=user" class="btn btn-light px-4 py-2">I am a User</a>
      <a href="/OneTapMed/auth/login.php?role=admin" class="btn btn-outline-light px-4 py-2">I am an Admin</a>
      <a href="/OneTapMed/auth/login.php?role=pharmacist" class="btn btn-outline-light px-4 py-2">I am a Pharmacist</a>
    </div>
  </div>
  <div class="row g-3">
    <div class="col-md-6">
      <div class="card card-soft">
        <div class="card-body">
          <h5 class="mb-2">Browse Medicines</h5>
          <p class="text-muted mb-3">Find devices, supplements and more.</p>
          <a class="btn btn-primary" href="/OneTapMed/user/browse.php">Go to Shop</a>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card card-soft">
        <div class="card-body">
          <h5 class="mb-2">Read Reviews</h5>
          <p class="text-muted mb-3">See what people are saying about OneTapMed.</p>
          <a class="btn btn-soft" href="/OneTapMed/user/reviews.php">Open Reviews</a>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
