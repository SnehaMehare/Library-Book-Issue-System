CREATE DATABASE library_db;
USE library_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100),
    password VARCHAR(100),
    role ENUM('user','admin') DEFAULT 'user'
);

CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150),
    author VARCHAR(100),
    stock INT
);

CREATE TABLE issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    book_id INT,
    issue_date DATE DEFAULT CURRENT_DATE,
    return_date DATE,
    status VARCHAR(30) DEFAULT 'Pending'
);

INSERT INTO users(name,email,password,role)
VALUES('Admin','admin@gmail.com','admin','admin');

<?php
session_start();
$con = mysqli_connect("localhost","root","","library_db");

/* LOGIN */
if(isset($_POST['login'])){
    $email=$_POST['email'];
    $pass=$_POST['password'];
    $q=mysqli_query($con,"SELECT * FROM users WHERE email='$email' AND password='$pass'");
    if(mysqli_num_rows($q)>0){
        $row=mysqli_fetch_assoc($q);
        $_SESSION['uid']=$row['id'];
        $_SESSION['role']=$row['role'];
    }
}

/* REGISTER */
if(isset($_POST['register'])){
    mysqli_query($con,"INSERT INTO users(name,email,password)
    VALUES('$_POST[name]','$_POST[email]','$_POST[password]')");
}

/* LOGOUT */
if(isset($_GET['logout'])){
    session_destroy();
    header("Location:index.php");
}

/* ADD BOOK (ADMIN) */
if(isset($_POST['add_book'])){
    mysqli_query($con,"INSERT INTO books(title,author,stock)
    VALUES('$_POST[title]','$_POST[author]','$_POST[stock]')");
}

/* ISSUE REQUEST (USER) */
if(isset($_GET['issue'])){
    mysqli_query($con,"INSERT INTO issues(user_id,book_id)
    VALUES($_SESSION[uid],$_GET[issue])");
}

/* APPROVE / REJECT ISSUE (ADMIN) */
if(isset($_GET['approve'])){
    mysqli_query($con,"UPDATE issues SET status='Approved',
    return_date=DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    WHERE id=$_GET[approve]");
}

if(isset($_GET['reject'])){
    mysqli_query($con,"UPDATE issues SET status='Rejected' WHERE id=$_GET[reject]");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Library Book Issue System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css">
</head>

<body class="container mt-4">

<h2 class="text-center">Library Book Issue System</h2>

<?php if(!isset($_SESSION['uid'])){ ?>

<!-- LOGIN -->
<form method="post">
<input class="form-control" name="email" placeholder="Email" required><br>
<input class="form-control" name="password" placeholder="Password" required><br>
<button class="btn btn-primary" name="login">Login</button>
</form>

<hr>

<!-- REGISTER -->
<form method="post">
<input class="form-control" name="name" placeholder="Name" required><br>
<input class="form-control" name="email" placeholder="Email" required><br>
<input class="form-control" name="password" placeholder="Password" required><br>
<button class="btn btn-success" name="register">Register</button>
</form>

<?php } else { ?>

<a href="?logout=1" class="btn btn-danger float-right">Logout</a>

<?php if($_SESSION['role']=='user'){ ?>

<!-- USER PANEL -->
<h4>Available Books</h4>

<?php
$q=mysqli_query($con,"SELECT * FROM books");
while($b=mysqli_fetch_assoc($q)){
echo "<div class='border p-2 mb-2'>
<b>$b[title]</b> by $b[author] | Stock: $b[stock]
<a href='?issue=$b[id]' class='btn btn-sm btn-info float-right'>Request Issue</a>
</div>";
}
?>

<h4 class="mt-4">My Issued Books</h4>

<?php
$q=mysqli_query($con,"SELECT i.*,b.title FROM issues i
JOIN books b ON i.book_id=b.id
WHERE i.user_id=$_SESSION[uid]");

while($r=mysqli_fetch_assoc($q)){
echo "<div class='border p-2 mb-2'>
Book: $r[title]<br>
Status: $r[status]<br>
Return Date: $r[return_date]
</div>";
}
?>

<?php } else { ?>

<!-- ADMIN PANEL -->
<h4>Add Book</h4>
<form method="post">
<input class="form-control" name="title" placeholder="Book Title" required><br>
<input class="form-control" name="author" placeholder="Author" required><br>
<input class="form-control" name="stock" placeholder="Stock" required><br>
<button class="btn btn-dark" name="add_book">Add Book</button>
</form>

<h4 class="mt-4">Issue Requests</h4>

<?php
$q=mysqli_query($con,"SELECT i.id,u.name,b.title,i.status
FROM issues i
JOIN users u ON i.user_id=u.id
JOIN books b ON i.book_id=b.id");

while($r=mysqli_fetch_assoc($q)){
echo "<div class='border p-2 mb-2'>
$r[name] requested <b>$r[title]</b> | Status: $r[status]
<a href='?approve=$r[id]' class='btn btn-sm btn-success'>Approve</a>
<a href='?reject=$r[id]' class='btn btn-sm btn-danger'>Reject</a>
</div>";
}
?>

<?php } } ?>

</body>
</html>
