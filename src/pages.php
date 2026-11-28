<?php
declare(strict_types=1);

/* =====================================================================
 * Auth pages
 * ===================================================================== */

function page_login(): void
{
    if (auth_user() !== null) {
        redirect('dashboard');
    }
    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $username = post('username');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Username and password are required.';
        } elseif (auth_attempt($username, $password)) {
            $to = $_SESSION['after_login'] ?? null;
            unset($_SESSION['after_login']);
            if ($to && str_contains($to, 'index.php')) {
                header('Location: ' . $to);
                exit;
            }
            redirect('dashboard');
        } else {
            $error = 'Invalid username or password.';
        }
    }
    view('login', ['error' => $error, 'title' => 'Login', 'flashes' => take_flashes()], false);
}

function page_logout(): void
{
    auth_logout();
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
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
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
    if (!is_admin()) {
        flash('warning', 'Only administrators can delete records.');
        redirect('customers');
    }
    $id = (int) get('id');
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
    if (!is_admin()) {
        flash('warning', 'Only administrators can delete measurements.');
        redirect('customers');
    }
    $m = measurement_find((int) get('id'));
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
    view('orders/form', [
        'title' => 'New Order',
        'customer' => customer_find($customerId),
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
    $d = [
        'order_no' => post('order_no'),
        'customer_id' => $customerId,
        'measurement_id' => post('measurement_id'),
        'type' => post('type', ORDER_TYPES[0]),
        'pieces' => (int) post('pieces', '1'),
        'fabric' => post('fabric'),
        'fabric_qty' => post('fabric_qty'),
        'order_date' => post('order_date', today()) ?: today(),
        'delivery_date' => post('delivery_date'),
        'status' => in_array(post('status'), ORDER_STATUSES, true) ? post('status') : 'Pending',
        'total' => (float) (post('total', '0') ?: 0),
        'paid' => (float) (post('paid', '0') ?: 0),
        'payment_note' => post('payment_note'),
        'notes' => post('notes'),
    ];
    $errors = [];
    if ($d['delivery_date'] !== '' && $d['delivery_date'] < $d['order_date']) {
        $errors['delivery_date'] = 'Delivery date cannot be earlier than the order date.';
    }
    if ($d['paid'] < 0 || $d['total'] < 0) {
        $errors['total'] = 'Amount cannot be negative.';
    }
    if ($errors) {
        view('orders/form', [
            'title' => 'New Order',
            'customer' => $c,
            'order' => array_merge($d, ['id' => $id]),
            'measurements' => measurements_for($customerId),
            'types' => ORDER_TYPES,
            'errors' => $errors,
        ]);
        return;
    }
    $oid = order_save($d, $id);
    flash('success', $id ? 'Order updated successfully.' : 'Order ' . 'created successfully.');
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
    $id = (int) post('id');
    $status = post('status');
    if (!in_array($status, ORDER_STATUSES, true)) {
        flash('danger', 'Ghalat status.');
        redirect('orders');
    }
    order_set_status($id, $status);
    flash('success', 'Status updated successfully: ' . $status);
    redirect('order', ['id' => $id]);
}

function page_order_delete(): void
{
    if (!is_admin()) {
        flash('warning', 'Only administrators can delete orders.');
        redirect('orders');
    }
    $id = (int) get('id');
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
            if ($name === '' || $username === '') {
                $errors[] = 'Name and username are required.';
            } elseif (!preg_match('/^[a-z0-9_.-]{3,30}$/i', $username)) {
                $errors[] = 'Username must be 3-30 characters (a-z, 0-9, _ . -).';
            } elseif ($exists) {
                $errors[] = 'This username already exists.';
            } elseif ($id === 0 && strlen($password) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            } elseif ($password !== '' && strlen($password) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            } else {
                user_save($id, $name, $username, $password, $role, $active);
                flash('success', 'User saved successfully.');
                redirect('users');
            }
        } elseif ($action === 'delete') {
            user_delete((int) post('id'));
            flash('success', 'User deleted successfully.');
            redirect('users');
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
        $editUser = row('SELECT id, username, name, role, active FROM users WHERE id = ?', [(int) get('edit')]);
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
