<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$s = seed_params();
$errors = [];
$values = $_POST;
$generalError = '';

if (is_post()) {
    verify_csrf();

    // Honeypot: a real person never sees or fills this field.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        log_activity('HONEYPOT_TRIGGERED', (string) ($_POST['username'] ?? ''), 'Hidden registration field was filled.');
        $_SESSION['pending_register'] = [
            'fake'      => true,
            'id_number' => '',
            'email'     => 'hidden@example.invalid',
            'username'  => '',
            'started'   => time(),
            'last_sent' => time(),
        ];
        redirect('verify.php?sent=1');
    }

    if (!captcha_verify((string) ($_POST['captcha'] ?? ''))) {
        $errors['captcha'] = 'Please solve the CAPTCHA.';
        log_activity('CAPTCHA_FAILED', (string) ($_POST['username'] ?? ''), 'Registration CAPTCHA failed.');
    } else {
        $result = validate_registration($_POST);
        $errors = $result['errors'];
        $values = array_merge($values, $result['values']);
        $values['extension'] = (string) ($_POST['extension'] ?? '');
        $values['extension_other'] = (string) ($_POST['extension_other'] ?? '');

        if (!$errors) {
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO users
                     (id_number, first_name, middle_name, family_name, name_extension, birthdate, age,
                      purok_street, barangay, municipality, province, country, zip_code,
                      email, username, password_hash, role, emergency_contact, skill_level, years_playing,
                      preferred_court, medical_notes_enc, email_verified_at, consent_at, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?)'
                );
                $stmt->execute([
                    $result['values']['id_number'],
                    $result['values']['first_name'],
                    $result['values']['middle_name'] !== '' ? $result['values']['middle_name'] : null,
                    $result['values']['family_name'],
                    $result['extension'],
                    $result['values']['birthdate'],
                    (int) $result['age'],
                    $result['values']['purok_street'],
                    $result['values']['barangay'],
                    $result['values']['municipality'],
                    $result['values']['province'],
                    $result['values']['country'],
                    $result['values']['zip_code'],
                    $result['values']['email'],
                    $result['values']['username'],
                    hash_password((string) $_POST['password']),
                    'user',
                    $result['values']['emergency_contact'],
                    $result['values']['skill_level'],
                    (int) $result['values']['years_playing'],
                    $result['values']['preferred_court'],
                    encrypt_sensitive($result['values']['medical_notes']),
                    db_now(),
                    db_now(),
                ]);

                $answerStmt = $pdo->prepare(
                    'INSERT INTO auth_answers (id_number, question_code, question_text, answer_hash, created_at)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($result['questions'] as $i => $code) {
                    $question = question_by_code($code);
                    if ($question === null) {
                        continue;
                    }
                    $answer = (string) ($_POST['auth_answer_' . $i] ?? '');
                    $answerStmt->execute([
                        $result['values']['id_number'],
                        $question['code'],
                        $question['text'],
                        hash_answer($answer),
                        db_now(),
                    ]);
                }

                $pdo->prepare(
                    'INSERT INTO password_history (id_number, password_hash, created_at) VALUES (?, ?, ?)'
                )->execute([
                    $result['values']['id_number'],
                    hash_password((string) $_POST['password']),
                    db_now(),
                ]);

                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ((string) $e->getCode() === '23000') {
                    $message = $e->getMessage();
                    if (stripos($message, 'id_number') !== false || stripos($message, 'PRIMARY') !== false) {
                        $errors['id_number'] = 'This ID Number is already registered.';
                    } elseif (stripos($message, 'email') !== false) {
                        $errors['email'] = 'This email is already registered.';
                    } elseif (stripos($message, 'username') !== false) {
                        $errors['username'] = 'This username is already taken.';
                    } else {
                        $generalError = 'The account could not be saved. Please try again.';
                    }
                } else {
                    throw $e;
                }
            }

            if (!$errors) {
                $user = [
                    'id_number'  => $result['values']['id_number'],
                    'first_name' => $result['values']['first_name'],
                    'username'   => $result['values']['username'],
                    'email'      => $result['values']['email'],
                ];
                log_activity('REGISTERED', $user['username'], 'Account created; email not yet verified.', $user['id_number']);
                $otp = otp_create($user['id_number'], 'register');
                $sent = otp_send_email($user, 'register', $otp['code'], $otp['expires_at']);
                $_SESSION['pending_register'] = [
                    'fake'      => false,
                    'id_number' => $user['id_number'],
                    'email'     => $user['email'],
                    'username'  => $user['username'],
                    'started'   => time(),
                    'last_sent' => time(),
                ];
                if (!$sent) {
                    flash('info', 'Your account was created, but the verification email could not be sent. Use Resend OTP below.');
                }
                redirect('verify.php');
            }
        }
    }
}

$v = static function (string $key, string $default = '') use ($values): string {
    return e((string) ($values[$key] ?? $default));
};
$err = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? (string) $errors[$key] : '';
};
$invalid = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' aria-invalid="true"' : '';
};

page_header('Register', 'register', 'auth-page auth-wide');
?>
<?php auth_card_open('Join the secure booking system', true); ?>
        <div class="eyebrow">Create your player account</div>
        <h1>Register</h1>
        <p class="muted">All fields marked <span class="req">*</span> are required. Every rule is checked
            in the browser and again on the server. Read the
            <a href="<?= e(url('privacy.php')) ?>" target="_blank" rel="noopener">Privacy Notice</a> before you register.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">Please fix the errors marked below. Your account was not saved.</div>
        <?php endif; ?>
        <?php if ($generalError): ?>
            <div class="alert alert-error" role="alert"><?= e($generalError) ?></div>
        <?php endif; ?>
        <div class="alert alert-error" id="client-error-summary" role="alert" hidden>
            Please fix the errors marked below. Your account was not saved.
        </div>

        <form id="register-form" method="post" action="<?= e(url('register.php')) ?>" novalidate
              data-name-max="<?= (int) $s['name_max'] ?>"
              data-username-min="<?= (int) $s['username_min'] ?>"
              data-username-max="<?= (int) $s['username_max'] ?>"
              data-password-min="<?= (int) $s['password_min'] ?>">
            <?= csrf_field() ?>

            <div class="honeypot" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="wizard-progress" id="register-wizard-progress" hidden>
                <div class="wizard-progress-head">
                    <span class="wizard-count" id="register-wizard-count" aria-live="polite">Step 1 of 6</span>
                    <span class="wizard-step-name" id="register-wizard-title">Personal information</span>
                </div>
                <div class="wizard-track" id="register-wizard-bar" role="progressbar" aria-label="Registration progress"
                     aria-valuemin="1" aria-valuemax="6" aria-valuenow="1">
                    <span class="wizard-fill" id="register-wizard-fill"></span>
                </div>
            </div>

            <fieldset data-step="1" data-step-title="Personal information">
                <legend>Personal information</legend>
                <div class="form-grid">
                    <div class="field span-4">
                        <label for="id_number">ID Number<span class="req">*</span></label>
                        <input type="text" id="id_number" name="id_number" placeholder="xxxx-xxxx"
                               value="<?= $v('id_number') ?>" maxlength="9" required<?= $invalid('id_number') ?>>
                        <span class="field-hint">Four digits, a hyphen, four digits.</span>
                        <span class="field-error" id="id_number-error"><?= e($err('id_number')) ?></span>
                    </div>
                    <div class="field span-4">
                        <label for="first_name">First Name<span class="req">*</span></label>
                        <input type="text" id="first_name" name="first_name" value="<?= $v('first_name') ?>"
                               maxlength="<?= (int) $s['name_max'] ?>" placeholder="Juan Carlo" required<?= $invalid('first_name') ?>>
                        <span class="field-error" id="first_name-error"><?= e($err('first_name')) ?></span>
                    </div>
                    <div class="field span-4">
                        <label for="middle_name">Middle Name<span class="optional">optional</span></label>
                        <input type="text" id="middle_name" name="middle_name" value="<?= $v('middle_name') ?>"
                               maxlength="<?= (int) $s['name_max'] ?>" placeholder="Reyes" aria-describedby="middle_name-hint"<?= $invalid('middle_name') ?>>
                        <span class="field-hint" id="middle_name-hint">Optional. 2–<?= (int) $s['name_max'] ?> characters.
                            <span class="char-count" id="middle_name-count" data-max="<?= (int) $s['name_max'] ?>"><?= mb_strlen((string) ($values['middle_name'] ?? '')) ?>/<?= (int) $s['name_max'] ?></span></span>
                        <span class="field-error" id="middle_name-error"><?= e($err('middle_name')) ?></span>
                    </div>
                    <div class="field span-4">
                        <label for="family_name">Family Name<span class="req">*</span></label>
                        <input type="text" id="family_name" name="family_name" value="<?= $v('family_name') ?>"
                               maxlength="<?= (int) $s['name_max'] ?>" placeholder="Dela Cruz" required<?= $invalid('family_name') ?>>
                        <span class="field-error" id="family_name-error"><?= e($err('family_name')) ?></span>
                    </div>
                    <div class="field span-4">
                        <label for="extension">Name Extension<span class="optional">optional</span></label>
                        <select id="extension" name="extension">
                            <option value="">None</option>
                            <option value="Jr." <?= ($values['extension'] ?? '') === 'Jr.' ? 'selected' : '' ?>>Jr.</option>
                            <option value="Sr." <?= ($values['extension'] ?? '') === 'Sr.' ? 'selected' : '' ?>>Sr.</option>
                            <option value="Other" <?= ($values['extension'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                        <span class="field-error" id="extension-error"><?= e($err('extension')) ?></span>
                    </div>
                    <div class="field span-4" id="extension-other-wrap" <?= ($values['extension'] ?? '') === 'Other' ? '' : 'hidden' ?>>
                        <label for="extension_other">Type the extension<span class="req">*</span></label>
                        <input type="text" id="extension_other" name="extension_other"
                               value="<?= $v('extension_other') ?>" maxlength="4" placeholder="I, II, III, IV, IX or X">
                        <span class="field-hint">Use I, II, III, IV, IX or X.</span>
                    </div>
                    <div class="field span-4">
                        <label for="birthdate">Birthdate<span class="req">*</span></label>
                        <input type="date" id="birthdate" name="birthdate" value="<?= $v('birthdate') ?>"
                               max="<?= e(date('Y-m-d')) ?>" required<?= $invalid('birthdate') ?>>
                        <span class="field-error" id="birthdate-error"><?= e($err('birthdate')) ?></span>
                    </div>
                    <div class="field span-4">
                        <label for="age_display">Age</label>
                        <input type="text" id="age_display" value="" readonly aria-readonly="true" placeholder="Auto-computed">
                        <span class="field-hint">Read-only. The server recalculates age from your birthdate.</span>
                    </div>
                </div>
            </fieldset>

            <fieldset data-step="2" data-step-title="Address">
                <legend>Address</legend>
                <div class="form-grid">
                    <div class="field span-6">
                        <label for="purok_street">Purok / Street<span class="req">*</span></label>
                        <input type="text" id="purok_street" name="purok_street" value="<?= $v('purok_street') ?>"
                               maxlength="50" placeholder="Purok 3, Rizal Street" required<?= $invalid('purok_street') ?>>
                        <span class="field-error" id="purok_street-error"><?= e($err('purok_street')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="barangay">Barangay<span class="req">*</span></label>
                        <input type="text" id="barangay" name="barangay" value="<?= $v('barangay') ?>"
                               maxlength="50" placeholder="Holy Redeemer" required<?= $invalid('barangay') ?>>
                        <span class="field-error" id="barangay-error"><?= e($err('barangay')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="municipality">Municipality / City<span class="req">*</span></label>
                        <input type="text" id="municipality" name="municipality" value="<?= $v('municipality') ?>"
                               maxlength="50" placeholder="Butuan City" required<?= $invalid('municipality') ?>>
                        <span class="field-error" id="municipality-error"><?= e($err('municipality')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="province">Province<span class="req">*</span></label>
                        <input type="text" id="province" name="province" value="<?= $v('province') ?>"
                               maxlength="50" placeholder="Agusan del Norte" required<?= $invalid('province') ?>>
                        <span class="field-error" id="province-error"><?= e($err('province')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="country">Country<span class="req">*</span></label>
                        <input type="text" id="country" name="country" value="<?= $v('country', 'Philippines') ?>"
                               maxlength="50" placeholder="Philippines" required<?= $invalid('country') ?>>
                        <span class="field-error" id="country-error"><?= e($err('country')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="zip_code">ZIP Code<span class="req">*</span></label>
                        <input type="text" id="zip_code" name="zip_code" value="<?= $v('zip_code') ?>"
                               maxlength="4" inputmode="numeric" placeholder="8600" required<?= $invalid('zip_code') ?>>
                        <span class="field-error" id="zip_code-error"><?= e($err('zip_code')) ?></span>
                    </div>
                </div>
            </fieldset>

            <fieldset data-step="3" data-step-title="Account and contact">
                <legend>Account and contact</legend>
                <div class="form-grid">
                    <div class="field span-6">
                        <label for="email">Email<span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= $v('email') ?>"
                               maxlength="100" placeholder="juan.delacruz@gmail.com" required<?= $invalid('email') ?>>
                        <span class="field-hint">Use a real inbox you can open on demo day. OTPs and alerts are sent here.</span>
                        <span class="field-error" id="email-error"><?= e($err('email')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="username">Username<span class="req">*</span></label>
                        <input type="text" id="username" name="username" value="<?= $v('username') ?>"
                               maxlength="<?= (int) $s['username_max'] ?>" placeholder="juandelacruz" required<?= $invalid('username') ?>>
                        <span class="field-hint">Letters and digits only; starts with a letter;
                            <?= (int) $s['username_min'] ?>–<?= (int) $s['username_max'] ?> characters.
                            Availability is checked as you type.</span>
                        <span class="field-error" id="username-error"><?= e($err('username')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="password">Password<span class="req">*</span></label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" maxlength="64"
                                   placeholder="At least <?= (int) $s['password_min'] ?> characters" required<?= $invalid('password') ?>>
                            <button type="button" class="show-password" data-toggle-password="password" aria-pressed="false">Show</button>
                        </div>
                        <div class="strength">
                            <div class="strength-track"><div class="strength-fill" id="strength-fill"></div></div>
                            <span class="strength-label" id="strength-label">Strength: —</span>
                        </div>
                        <span class="field-hint">At least <?= (int) $s['password_min'] ?> characters, maximum 64.
                            Weak passwords cannot be submitted.</span>
                        <span class="field-error" id="password-error"><?= e($err('password')) ?></span>
                    </div>
                    <div class="field span-6">
                        <label for="password_confirm">Re-enter Password<span class="req">*</span></label>
                        <div class="password-wrap">
                            <input type="password" id="password_confirm" name="password_confirm" maxlength="64"
                                   placeholder="Type the same password again" required>
                            <button type="button" class="show-password" data-toggle-password="password_confirm" aria-pressed="false">Show</button>
                        </div>
                        <span class="field-error" id="password_confirm-error"></span>
                    </div>
                    <div class="field span-6">
                        <label for="emergency_contact">Emergency Contact Number<span class="req">*</span></label>
                        <input type="text" id="emergency_contact" name="emergency_contact"
                               value="<?= $v('emergency_contact') ?>" maxlength="11" inputmode="numeric"
                               placeholder="09123456789" required<?= $invalid('emergency_contact') ?>>
                        <span class="field-hint">11 digits, starting with 09.</span>
                        <span class="field-error" id="emergency_contact-error"><?= e($err('emergency_contact')) ?></span>
                    </div>
                </div>
            </fieldset>

            <fieldset data-step="4" data-step-title="Pickleball profile">
                <legend>Pickleball profile</legend>
                <div class="form-grid">
                    <div class="field span-4">
                        <label for="skill_level">Skill Level<span class="req">*</span></label>
                        <select id="skill_level" name="skill_level" required<?= $invalid('skill_level') ?>>
                            <option value="">Select one</option>
                            <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'Pro'] as $option): ?>
                                <option value="<?= e($option) ?>" <?= ($values['skill_level'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="skill_level-error"><?= e($err('skill_level')) ?></span>
                    </div>
                    <div class="field span-4">
                        <label for="years_playing">Years Playing<span class="req">*</span></label>
                        <input type="number" id="years_playing" name="years_playing" min="0" max="60" step="1"
                               value="<?= $v('years_playing') ?>" placeholder="0" required<?= $invalid('years_playing') ?>>
                        <span class="field-error" id="years_playing-error"><?= e($err('years_playing')) ?></span>
                    </div>
                    <div class="field span-4">
                        <label for="preferred_court">Preferred Court<span class="req">*</span></label>
                        <select id="preferred_court" name="preferred_court" required<?= $invalid('preferred_court') ?>>
                            <option value="">Select one</option>
                            <?php foreach (['Court 1', 'Court 2', 'Court 3', 'Court 4'] as $option): ?>
                                <option value="<?= e($option) ?>" <?= ($values['preferred_court'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="preferred_court-error"><?= e($err('preferred_court')) ?></span>
                    </div>
                    <div class="field span-12">
                        <label for="medical_notes">Medical Notes / Known Allergies<span class="optional">optional</span></label>
                        <textarea id="medical_notes" name="medical_notes" maxlength="500" placeholder="Example: allergic to pollen"<?= $invalid('medical_notes') ?>><?= $v('medical_notes') ?></textarea>
                        <span class="field-hint">Letters, numbers, commas, periods, hyphens and spaces; at most 500 characters.
                            This sensitive field is encrypted with AES-256-GCM in the database.</span>
                        <span class="field-error" id="medical_notes-error"><?= e($err('medical_notes')) ?></span>
                    </div>
                </div>
            </fieldset>

            <fieldset data-step="5" data-step-title="Authentication questions">
                <legend>Authentication questions</legend>
                <p class="field-hint">Choose three different questions from the bank. A question you already
                    picked disappears from the other lists so the same question cannot be used twice.
                    Answers are 2–50 characters, letters and spaces only, and are stored hashed.</p>
                <?php
                $questionOptions = question_options();
                $chosenQuestions = [];
                for ($i = 1; $i <= 3; $i++) {
                    if (is_post()) {
                        $chosenQuestions[$i] = strtoupper(trim((string) ($_POST['auth_question_' . $i] ?? '')));
                    } else {
                        $chosenQuestions[$i] = '';
                    }
                }
                ?>
                <div class="form-grid">
                    <?php for ($n = 1; $n <= 3; $n++): ?>
                        <?php
                        $takenEarlier = [];
                        for ($j = 1; $j < $n; $j++) {
                            $takenEarlier[$chosenQuestions[$j]] = true;
                        }
                        ?>
                        <div class="field span-12">
                            <label for="auth_question_<?= $n ?>">Question <?= chr(64 + $n) ?><span class="req">*</span></label>
                            <select id="auth_question_<?= $n ?>" name="auth_question_<?= $n ?>" required<?= $invalid('auth_question_' . $n) ?>>
                                <option value="">Select one</option>
                                <?php foreach ($questionOptions as $code => $text): ?>
                                    <option value="<?= e($code) ?>"
                                        <?= $chosenQuestions[$n] === $code ? 'selected' : '' ?>
                                        <?= isset($takenEarlier[$code]) && $chosenQuestions[$n] !== $code ? 'hidden disabled' : '' ?>><?= e($text) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-error" id="auth_question_<?= $n ?>-error"><?= e($err('auth_question_' . $n)) ?></span>
                        </div>
                        <div class="field span-12">
                            <label for="auth_answer_<?= $n ?>">Answer to question <?= chr(64 + $n) ?><span class="req">*</span></label>
                            <input type="text" id="auth_answer_<?= $n ?>" name="auth_answer_<?= $n ?>"
                                   value="<?= $v('auth_answer_' . $n) ?>" maxlength="50" placeholder="Letters and spaces only"
                                   required<?= $invalid('auth_answer_' . $n) ?>>
                            <span class="field-error" id="auth_answer_<?= $n ?>-error"><?= e($err('auth_answer_' . $n)) ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </fieldset>

            <fieldset data-step="6" data-step-title="Privacy consent and bot protection">
                <legend>Privacy consent and bot protection</legend>
                <div class="field">
                    <label class="checkbox-row" for="consent">
                        <input type="checkbox" id="consent" name="consent" value="1" <?= isset($values['consent']) && $values['consent'] === '1' ? 'checked' : '' ?>>
                        <span>I have read the <a href="<?= e(url('privacy.php')) ?>" target="_blank" rel="noopener">Privacy Notice</a>
                            and agree to the collection and processing of my personal data in accordance with the
                            Data Privacy Act of 2012 (RA 10173).<span class="req">*</span></span>
                    </label>
                    <span class="field-error" id="consent-error"><?= e($err('consent')) ?></span>
                </div>

                <div class="field">
                    <label for="captcha">CAPTCHA<span class="req">*</span></label>
                    <div class="captcha-row">
                        <img id="captcha-image" src="<?= e(url('captcha.php')) ?>" data-src="<?= e(url('captcha.php')) ?>"
                             alt="CAPTCHA image. Type the characters shown." width="230" height="74">
                        <button type="button" class="btn secondary small" data-captcha-refresh="captcha-image">New image</button>
                        <input type="text" id="captcha" name="captcha" maxlength="6" autocomplete="off"
                               placeholder="Type the characters" required<?= $invalid('captcha') ?>>
                    </div>
                    <span class="field-hint">Case-insensitive. A new image is generated after every attempt.</span>
                    <span class="field-error" id="captcha-error"><?= e($err('captcha')) ?></span>
                </div>
            </fieldset>

            <div class="actions">
                <div class="wizard-nav" id="register-wizard-nav" hidden>
                    <button type="button" class="btn secondary" id="register-back" hidden>Back</button>
                    <button type="button" class="btn" id="register-next">Next</button>
                </div>
                <button type="submit" class="btn" id="register-submit">Create account</button>
                <a class="btn secondary" href="<?= e(url('login.php')) ?>">I already have an account</a>
            </div>
        </form>
<?php auth_card_close(); ?>
<?php page_footer(['register.js', 'register-wizard.js']); ?>
