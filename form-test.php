<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    echo "<h2 style='color:green'>✅ Form submission WORKS!</h2>";
    echo "<p>PHP received the form correctly.</p>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Form Test</title>
</head>
<body style="font-family:sans-serif;padding:40px;">
    <h2>Button Test</h2>
    <form method="POST">
        <input type="text" name="test_field"
               placeholder="Type anything"
               style="padding:10px;margin-bottom:10px;display:block;width:300px;">
        <button type="submit"
                name="place_order"
                onclick="return testSubmit()"
                style="padding:14px 28px;background:#e94560;
                       color:#fff;border:none;font-size:1rem;
                       cursor:pointer;border-radius:8px;">
            Test Place Order Button
        </button>
    </form>
    <script>
    function testSubmit() {
        const field = document.querySelector('input[name="test_field"]').value;
        if (!field) {
            alert('Please type something first');
            return false;
        }
        console.log('Submitting form...');
        return true;
    }
    </script>
</body>
</html>