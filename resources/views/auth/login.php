<?php
declare(strict_types=1);
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm p-4">
            <h1 class="h4 fw-bold mb-3"><?= e(lang('login')) ?></h1>
            <form method="POST" action="/login">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="mb-3">
                    <label class="form-label">Логин или Email</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Пароль</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100"><?= e(lang('login')) ?></button>
            </form>
        </div>
    </div>
</div>
