<?php
declare(strict_types=1);

/* =====================================================================
 * Auth pages
 * ===================================================================== */

function page_login(): void
{
    $current = auth_user();
    if ($current !== null) {
        redirect((int) ($current['must_change_password'] ?? 0) === 1 ? 'change_password' : 'dashboard');
    }
    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $username = post('username');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Username and password are required.';
        } elseif (auth_attempt($username, $password)) {
            $user = auth_user();
            if ($user !== null && (int) ($user['must_change_password'] ?? 0) === 1) {
                flash('warning', 'For your security, please replace the temporary password now.');
                redirect('change_password');
            }
            $to = safe_local_url((string) ($_SESSION['after_login'] ?? ''));
            unset($_SESSION['after_login']);
            if ($to !== null && str_contains($to, 'index.php')) {
                header('Location: ' . $to);
                exit;
            }
            redirect('dashboard');
        } else {
            $error = $_SESSION['login_error'] ?? 'Invalid username or password.';
            unset($_SESSION['login_error']);
        }
    }
    view('login', ['error' => $error, 'title' => 'Login', 'flashes' => take_flashes()], false);
}

function page_logout(): void
{
    require_post();
    auth_logout();
}

function page_change_password(): void
{
    $user = auth_user();
    if ($user === null) {
        redirect('login');
    }

    $errors = [];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!auth_verify_current_password($current)) {
            $errors[] = 'Current password is incorrect.';
        } elseif (!password_is_strong($new)) {
            $errors[] = 'New password must be at least 10 characters and include uppercase, lowercase and a number.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        } elseif (hash_equals($current, $new)) {
            $errors[] = 'New password must be different from the current password.';
        } else {
            user_set_password((int) $user['id'], $new, false);
            session_regenerate_id(true);
            csrf_rotate();
            flash('success', 'Password changed successfully.');
            redirect('dashboard');
        }
    }

    view('change_password', [
        'title' => 'Change Password',
        'errors' => $errors,
    ]);
}

/* =====================================================================
 * Dashboard
 * ===================================================================== */

function page_dashboard(): void
{
    $stats = dashboard_stats();
    $dueOrders = order_list(['due' => 'overdue']);
    $recent = order_list(['due' => 'today']);
    $latest = array_slice(order_list([]), 0, 8);
    view('dashboard', [
        'title' => 'Dashboard',
        'stats' => $stats,
        'overdue' => $dueOrders,
        'todayDelivery' => $recent,
        'latest' => $latest,
        'activity' => is_admin() ? activity_log(8) : [],
    ]);
}

/* =====================================================================
 * Customers
 * ===================================================================== */

function page_customers(): void
{
    $search = get('q');
    view('customers/list', [
        'title' => 'Customers',
        'search' => $search,
        'customers' => customer_list($search),
        'counts' => ['total' => customer_count()],
    ]);
}

function page_customer_new(): void
{
    view('customers/form', [
        'title' => 'New Customer',
        'customer' => ['name' => '', 'phone' => '', 'email' => '', 'gender' => 'Male', 'address' => '', 'notes' => ''],
        'errors' => [],
        'ret' => get('ret'),
    ]);
}

function page_customer_edit(): void
{
    $c = customer_find((int) get('id'));
    if (!$c) {
        flash('danger', 'Customer not found.');
        redirect('customers');
    }
    view('customers/form', [
        'title' => 'Edit Customer',
        'customer' => $c,
        'errors' => [],
        'ret' => get('ret'),
    ]);
}

function page_customer_save(): void
{
    $id = get('id') !== '' ? (int) get('id') : (post('id') !== '' ? (int) post('id') : null);
    $d = ['name' => post('name'), 'phone' => post('phone'), 'email' => post('email'),
        'gender' => post('gender', 'Male'), 'address' => post('address'), 'notes' => post('notes')];
    $errors = [];
    if ($d['name'] === '') {
        $errors['name'] = 'Name is required.';
    } elseif (strlen($d['name']) > 100) {
        $errors['name'] = 'Name is too long (max 100 characters).';
    }
    if ($d['phone'] !== '' && !preg_match('/^[0-9+\- ()]{6,20}$/', $d['phone'])) {
        $errors['phone'] = 'Enter a valid phone number.';
    }
    if ($d['email'] !== '' && (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 120)) {
        $errors['email'] = 'Enter a valid email address (max 120 characters).';
    }
    if (!$errors && customer_exists($d['name'], $d['phone'], $id)) {
        $errors['name'] = 'A customer with this name and phone number already exists.';
    }
    if ($errors) {
        view('customers/form', ['title' => $id ? 'Edit Customer' : 'New Customer',
            'customer' => array_merge($d, ['id' => $id]), 'errors' => $errors, 'ret' => post('ret')]);
        return;
    }
    $newId = customer_save($d, $id);
    flash('success', $id ? 'Customer updated successfully.' : 'Customer added successfully.');
    $ret = post('ret');
    if ($ret === 'order') {
        redirect('order_new', ['customer_id' => $newId]);
    }
    redirect('customer', ['id' => $newId]);
}

function page_customer(): void
{
    $id = (int) get('id');
    $c = customer_find($id);
    if (!$c) {
        flash('danger', 'Customer not found.');
        redirect('customers');
    }
    $orders = rows(
        'SELECT o.*, (o.total - o.paid) AS balance FROM orders o WHERE o.customer_id = ? ORDER BY o.id DESC',
        [$id]
    );
    view('customers/show', [
        'title' => $c['name'],
        'customer' => $c,
        'measurements' => measurements_for($id),
        'orders' => $orders,
    ]);
}

function page_customer_delete(): void
{
    require_post();
    if (!is_admin()) {
        flash('warning', 'Only administrators can delete records.');
        redirect('customers');
    }
    $id = (int) (post('id') ?: get('id'));
    if ($id <= 0 || customer_find($id) === null) {
        flash('danger', 'Customer not found.');
        redirect('customers');
    }
    customer_delete($id);
    log_activity('customer.delete', (string) $id);
    flash('success', 'Customer and all related records were deleted.');
    redirect('customers');
}

/* =====================================================================
 * Measurements
 * ===================================================================== */

function page_measurement_new(): void
{
    $customerId = (int) get('customer_id');
    $c = customer_find($customerId);
    if (!$c) {
        flash('danger', 'Please select a customer first.');
        redirect('customers');
    }
    $data = [];
    $title = '';
    $garment = 'Shalwar Kameez';
    $notes = '';
    $method = 'body';
    $unit = 'in';
    $fitting = 'Regular';
    $ease = '';
    $copyId = (int) get('copy');
    if ($copyId) {
        $m = measurement_find($copyId);
        if ($m && (int) $m['customer_id'] === $customerId) {
            $data = $m['data'];
            $title = 'Copy of ' . $m['title'];
            $garment = $m['garment'];
            $notes = $m['notes'] ?? '';
            $method = $m['method'] ?? 'body';
            $unit = $m['unit'] ?? 'in';
            $fitting = $m['fitting'] ?? 'Regular';
            $ease = $m['ease'] ?? '';
        }
    }
    view('measurements/form', [
        'title' => 'New Measurement',
        'customer' => $c,
        'measurement' => [
            'id' => null, 'title' => $title, 'garment' => $garment, 'data' => $data,
            'notes' => $notes, 'method' => $method, 'unit' => $unit,
            'fitting' => $fitting, 'ease' => $ease,
        ],
        'errors' => [],
    ]);
}

function page_measurement_edit(): void
{
    $m = measurement_find((int) get('id'));
    if (!$m) {
        flash('danger', 'Measurement not found.');
        redirect('customers');
    }
    $c = customer_find((int) $m['customer_id']);
    view('measurements/form', [
        'title' => 'Edit Measurement',
        'customer' => $c,
        'measurement' => $m,
        'errors' => [],
    ]);
}

function page_measurement_save(): void
{
    $id = get('id') !== '' ? (int) get('id') : (post('id') !== '' ? (int) post('id') : null);
    $customerId = (int) post('customer_id');
    $c = customer_find($customerId);
    if (!$c) {
        flash('danger', 'Customer not found.');
        redirect('customers');
    }
    $errors = [];
    $d = [
        'customer_id' => $customerId,
        'title' => post('title', 'Measurement'),
        'method' => post('method', 'body') === 'suit' ? 'suit' : 'body',
        'unit' => post('unit', 'in') === 'cm' ? 'cm' : 'in',
        'fitting' => post('fitting', 'Regular'),
        'ease' => post('ease'),
        'garment' => post('garment', 'Shalwar Kameez'),
        'values' => measurement_collect($_POST, $errors),
        'notes' => post('notes'),
    ];
    if ($d['title'] === '') {
        $errors['title'] = 'A measurement title is required.';
    } elseif (strlen($d['title']) > 100) {
        $errors['title'] = 'Title is too long (max 100 characters).';
    }
    if (!isset(MEASUREMENT_FITTINGS[$d['fitting']]) && !in_array($d['fitting'], MEASUREMENT_FITTINGS, true)) {
        $d['fitting'] = 'Regular';
    }
    if ($d['method'] === 'body' && $d['ease'] !== '') {
        $cleanEase = str_replace(['″', '"', 'cm', ' ', '+'], '', strtolower($d['ease']));
        if (!is_numeric($cleanEase) && !preg_match('/^\d+(?:\.\d+)?(?:-\d+(?:\.\d+)?)?$/', $cleanEase)) {
            $errors['ease'] = 'Enter a valid ease allowance (e.g. 3 or +3).';
        }
    }
    if (!$errors && count($d['values']) === 0) {
        $errors['values'] = 'Enter at least one measurement value.';
    }
    if (!$errors && measurement_exists($customerId, $d['title'], $d['method'], $id)) {
        $errors['title'] = 'A measurement with this title already exists for this customer and method.';
    }
    if ($errors) {
        view('measurements/form', [
            'title' => $id ? 'Edit Measurement' : 'New Measurement',
            'customer' => $c,
            'measurement' => array_merge([
                'id' => $id, 'title' => '', 'garment' => 'Shalwar Kameez', 'data' => [],
                'notes' => '', 'method' => 'body', 'unit' => 'in', 'fitting' => 'Regular', 'ease' => '',
            ], $d, ['data' => $d['values']]),
            'errors' => $errors,
        ]);
        return;
    }
    $newId = measurement_save($d, $id);
    flash('success', 'Measurement saved successfully.');
    redirect('measurement_history', ['customer_id' => $customerId]);
}

function page_measurement_delete(): void
{
    require_post();
    if (!is_admin()) {
        flash('warning', 'Only administrators can delete measurements.');
        redirect('customers');
    }
    $m = measurement_find((int) (post('id') ?: get('id')));
    if (!$m) {
        redirect('customers');
    }
    $cid = (int) $m['customer_id'];
    measurement_delete((int) $m['id']);
    log_activity('measurement.delete', '#' . $m['id']);
    flash('success', 'Measurement deleted successfully.');
    redirect('measurement_history', ['customer_id' => $cid]);
}

function page_measurement_history(): void
{
    $customerId = (int) get('customer_id');
    $c = customer_find($customerId);
    if (!$c) {
        flash('danger', 'Customer not found.');
        redirect('customers');
    }
    view('measurements/history', [
        'title' => 'Measurement History',
        'customer' => $c,
        'measurements' => measurements_for($customerId),
    ]);
}

function page_measurement_print(): void
{
    $m = measurement_find((int) get('id'));
    if (!$m) {
        redirect('customers');
    }
    $c = customer_find((int) $m['customer_id']);
    view('print/measurement', [
        'title' => 'Measurement Slip - ' . $c['name'],
        'customer' => $c,
        'm' => $m,
        'labels' => measurement_labels(),
        'groups' => measurement_groups(),
    ], false);
}

/* =====================================================================
 * Orders
 * ===================================================================== */

function page_orders(): void
{
    view('orders/list', [
        'title' => 'Orders',
        'orders' => order_list(['status' => get('status'), 'due' => get('due'), 'q' => get('q')]),
        'filters' => ['status' => get('status'), 'due' => get('due'), 'q' => get('q')],
        'statuses' => ['All' => 'All statuses'] + array_combine(ORDER_STATUSES, ORDER_STATUSES),
    ]);
}

function page_order_new(): void
{
    $customerId = (int) get('customer_id');
    if (!$customerId) {
        // let the tailor pick a customer first
        view('orders/pick_customer', ['title' => 'New Order - Select Customer', 'customers' => customer_list('', 500)]);
        return;
    }
    $customer = customer_find($customerId);
    if (!$customer) {
        flash('danger', 'Customer not found.');
        redirect('order_new');
    }
    view('orders/form', [
        'title' => 'New Order',
        'customer' => $customer,
        'order' => [
            'id' => null, 'order_no' => '', 'type' => 'Shalwar Kameez (2 pc)', 'pieces' => 1,
            'fabric' => '', 'fabric_qty' => '', 'order_date' => today(),
            'delivery_date' => date('Y-m-d', strtotime('+7 days')), 'status' => 'Pending',
            'total' => '', 'paid' => '', 'payment_note' => '', 'notes' => '', 'measurement_id' => '',
        ],
        'measurements' => measurements_for($customerId),
        'types' => ORDER_TYPES,
        'errors' => [],
    ]);
}

function page_order_edit(): void
{
    $o = order_find((int) get('id'));
    if (!$o) {
        flash('danger', 'Order not found.');
        redirect('orders');
    }
    view('orders/form', [
        'title' => 'Edit Order ' . $o['order_no'],
        'customer' => ['id' => $o['customer_id'], 'name' => $o['customer_name'], 'code' => $o['customer_code']],
        'order' => $o,
        'measurements' => measurements_for((int) $o['customer_id']),
        'types' => ORDER_TYPES,
        'errors' => [],
    ]);
}

function page_order_save(): void
{
    $id = get('id') !== '' ? (int) get('id') : (post('id') !== '' ? (int) post('id') : null);
    $customerId = (int) post('customer_id');
    $c = customer_find($customerId);
    if (!$c) {
        flash('danger', 'Please select a customer.');
        redirect('orders');
    }
    $type = post('type', ORDER_TYPES[0]);
    $measurementId = post('measurement_id');
    $pieces = (int) post('pieces', '1');
    $orderDate = post('order_date', today()) ?: today();
    $deliveryDate = post('delivery_date');
    $status = post('status');

    $d = [
        'order_no' => '', // order numbers are always generated server-side
        'customer_id' => $customerId,
        'measurement_id' => $measurementId,
        'type' => in_array($type, ORDER_TYPES, true) ? $type : ORDER_TYPES[0],
        'pieces' => $pieces,
        'fabric' => post('fabric'),
        'fabric_qty' => post('fabric_qty'),
        'order_date' => $orderDate,
        'delivery_date' => $deliveryDate,
        'status' => in_array($status, ORDER_STATUSES, true) ? $status : 'Pending',
        'total' => (float) (post('total', '0') ?: 0),
        'paid' => (float) (post('paid', '0') ?: 0),
        'payment_note' => post('payment_note'),
        'notes' => post('notes'),
    ];
    $errors = [];

    if (!valid_date($orderDate)) {
        $errors['order_date'] = 'Enter a valid order date.';
    }
    if ($deliveryDate !== '' && !valid_date($deliveryDate)) {
        $errors['delivery_date'] = 'Enter a valid delivery date.';
    } elseif ($deliveryDate !== '' && valid_date($orderDate) && $deliveryDate < $orderDate) {
        $errors['delivery_date'] = 'Delivery date cannot be earlier than the order date.';
    }
    if ($pieces < 1 || $pieces > 99) {
        $errors['pieces'] = 'Pieces must be between 1 and 99.';
    }
    if ($d['paid'] < 0 || $d['total'] < 0) {
        $errors['total'] = 'Amount cannot be negative.';
    } elseif ($d['paid'] > $d['total']) {
        $errors['paid'] = 'Received amount cannot be greater than the total.';
    }
    if ($measurementId !== '') {
        $measurement = measurement_find((int) $measurementId);
        if (!$measurement || (int) $measurement['customer_id'] !== $customerId) {
            $errors['measurement_id'] = 'Selected measurement does not belong to this customer.';
        }
    }

    if ($errors) {
        $existing = $id ? order_find($id) : null;
        view('orders/form', [
            'title' => $id ? 'Edit Order' : 'New Order',
            'customer' => $c,
            'order' => array_merge($d, ['id' => $id, 'order_no' => $existing['order_no'] ?? '']),
            'measurements' => measurements_for($customerId),
            'types' => ORDER_TYPES,
            'errors' => $errors,
        ]);
        return;
    }
    $oid = order_save($d, $id);
    flash('success', $id ? 'Order updated successfully.' : 'Order created successfully.');
    redirect('order', ['id' => $oid]);
}

function page_order(): void
{
    $o = order_find((int) get('id'));
    if (!$o) {
        flash('danger', 'Order not found.');
        redirect('orders');
    }
    view('orders/show', [
        'title' => 'Order ' . $o['order_no'],
        'order' => $o,
        'labels' => measurement_labels(),
        'groups' => measurement_groups(),
    ]);
}

function page_order_status(): void
{
    require_post();
    $id = (int) post('id');
    $status = post('status');
    if (!in_array($status, ORDER_STATUSES, true) || order_find($id) === null) {
        flash('danger', 'Invalid order or status.');
        redirect('orders');
    }
    order_set_status($id, $status);
    flash('success', 'Status updated successfully: ' . $status);
    redirect('order', ['id' => $id]);
}

function page_order_delete(): void
{
    require_post();
    if (!is_admin()) {
        flash('warning', 'Only administrators can delete orders.');
        redirect('orders');
    }
    $id = (int) (post('id') ?: get('id'));
    if ($id <= 0 || order_find($id) === null) {
        flash('danger', 'Order not found.');
        redirect('orders');
    }
    order_delete($id);
    flash('success', 'Order deleted successfully.');
    redirect('orders');
}

function page_order_print(): void
{
    $o = order_find((int) get('id'));
    if (!$o) {
        redirect('orders');
    }
    view('print/order', [
        'title' => 'Slip ' . $o['order_no'],
        'order' => $o,
        'labels' => measurement_labels(),
        'groups' => measurement_groups(),
    ], false);
}

/* =====================================================================
 * Admin: users, settings
 * ===================================================================== */

function page_users(): void
{
    require_admin();
    $errors = [];
    $editUser = null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $action = post('action');
        if ($action === 'save') {
            $id = (int) post('id');
            $name = post('name');
            $username = post('username');
            $password = post('password');
            $role = post('role') === 'admin' ? 'admin' : 'staff';
            $active = post('active') === '1' ? 1 : 0;
            $exists = row('SELECT id FROM users WHERE username = ? AND id != ?', [$username, $id]);
            $target = $id > 0 ? user_find($id) : null;

            if ($id > 0 && $target === null) {
                $errors[] = 'User not found.';
            } elseif ($name === '' || $username === '') {
                $errors[] = 'Name and username are required.';
            } elseif (!preg_match('/^[a-z0-9_.-]{3,30}$/i', $username)) {
                $errors[] = 'Username must be 3-30 characters (a-z, 0-9, _ . -).';
            } elseif ($exists) {
                $errors[] = 'This username already exists.';
            } elseif ($id === 0 && !password_is_strong($password)) {
                $errors[] = 'Password must be at least 10 characters and include uppercase, lowercase and a number.';
            } elseif ($password !== '' && !password_is_strong($password)) {
                $errors[] = 'Password must be at least 10 characters and include uppercase, lowercase and a number.';
            } elseif ($id > 0 && $id === current_user_id() && ($active !== 1 || $role !== 'admin')) {
                $errors[] = 'You cannot disable or demote your own administrator account.';
            } elseif ($target !== null && $target['role'] === 'admin' && (int) $target['active'] === 1
                && ($role !== 'admin' || $active !== 1) && user_is_last_active_admin($id)) {
                $errors[] = 'At least one active administrator account is required.';
            } else {
                user_save($id, $name, $username, $password, $role, $active);
                flash('success', 'User saved successfully.');
                redirect('users');
            }
        } elseif ($action === 'delete') {
            $id = (int) post('id');
            $target = user_find($id);
            if ($target === null) {
                $errors[] = 'User not found.';
            } elseif ($id === current_user_id()) {
                $errors[] = 'You cannot delete your own account.';
            } elseif (user_is_last_active_admin($id)) {
                $errors[] = 'At least one active administrator account is required.';
            } else {
                user_delete($id);
                flash('success', 'User deleted successfully.');
                redirect('users');
            }
        }
    }
    if ($errors) {
        // re-fill the form with what was submitted
        $editUser = [
            'id' => (int) ($_POST['id'] ?? 0),
            'username' => (string) ($_POST['username'] ?? ''),
            'name' => (string) ($_POST['name'] ?? ''),
            'role' => (string) ($_POST['role'] ?? 'staff'),
            'active' => (int) ($_POST['active'] ?? 1),
        ];
    } elseif (get('edit') !== '') {
        $editUser = user_find((int) get('edit'));
    }
    view('users', ['title' => 'Users', 'users' => user_list(), 'errors' => $errors, 'editUser' => $editUser]);
}

function page_settings(): void
{
    require_admin();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        settings_save([
            'shop_name' => post('shop_name'),
            'shop_tagline' => post('shop_tagline'),
            'shop_address' => post('shop_address'),
            'shop_phone' => post('shop_phone'),
            'currency_symbol' => post('currency_symbol', 'Rs.'),
            'default_loosing' => post('default_loosing'),
            'order_prefix' => strtoupper(preg_replace('/[^A-Z0-9]/i', '', post('order_prefix')) ?: 'ORD'),
        ]);
        flash('success', 'Settings saved successfully.');
        redirect('settings');
    }
    view('settings', ['title' => 'Settings', 'settings' => settings_all()]);
}
