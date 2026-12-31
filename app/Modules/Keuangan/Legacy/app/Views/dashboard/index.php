<?php
/**
 * Main Dynamic Switcher View for SIMAKU Dashboard
 */

if ($user_role === 'admin' || $user_role === 'approver') {
    $this->view('dashboard/admin', $data);
} else {
    $this->view('dashboard/pengaju', $data);
}
