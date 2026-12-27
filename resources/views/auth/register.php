<?php
declare(strict_types=1);
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm p-4">
            <h1 class="h4 fw-bold mb-3"><?= e(lang('register')) ?></h1>
            <form method="POST" action="/register">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="mb-3">
                    <label class="form-label">Логин (3–32 символа)</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Пароль (мин. 6 символов)</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-success w-100"><?= e(lang('register')) ?></button>
            </form>
        </div>
    </div>
</div>
