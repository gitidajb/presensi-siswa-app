<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance App</title>
    <link rel="stylesheet" href="{{asset('assets/css/scan.css')}}">
    <link rel="manifest" href="manifest.json">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="profile">
                <img src="{{asset('assets/img/logo.png')}}" alt="Profile Picture" class="profile-pic">
                <div class="profile-details">
                    <h2>SEKOLAH TELADAN</h2>
                    <p>BERAKHLAK . QURANI . SMART</p>
                </div>
            </div>
        </div>

        <div class="container-20">
            <div class="shift-info box">
                <h3>Shift Pagi</h3>
                <p>Senin, 25 Juli 2020</p>
                <div class="time-range">
                    <span>08.00 am - 02.45 pm</span>
                </div>
                <div class="countdown">
                    <p>15 menit menuju ganti shift</p>
                </div>
                <button class="detail-btn">Detail</button>
            </div>
    
            <div class="leaderboard box">
                <h3>Attendance Leaderboard</h3>
                <ul>
                    <li>
                        <span>Siti Nurbaya</span>
                        <span class="points">98 Point</span>
                        <span class="position">1</span>
                    </li>
                    <li>
                        <span>David Michel</span>
                        <span class="points">95 Point</span>
                        <span class="position">2</span>
                    </li>
                    <li>
                        <span>Yakin Habib</span>
                        <span class="points">90 Point</span>
                        <span class="position">3</span>
                    </li>
                    <li>
                        <span>Zumiati</span>
                        <span class="points">89 Point</span>
                        <span class="position">4</span>
                    </li>
                </ul>
            </div>
    
            <div class="navbar">
                <button class="nav-btn home">Home</button>
                <button class="nav-btn scan">🔍</button>
                <button class="nav-btn schedule">Schedule</button>
            </div>
        </div>
    </div>
</body>
</html>
