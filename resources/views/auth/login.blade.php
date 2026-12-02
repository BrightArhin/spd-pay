<!doctype html>
<html lang="en">

<head>
    <title>Bank Advice</title>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@100;200;300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{asset('css/style.css')}}">
</head>

<body id="form-body">
<section class="bg">
    <div class="left-column">

        <div class="hero-container">
            <img src="{{asset('img/hero.png')}}" id="hero-img"></div>
    </div>
    <div class="right-column">
        <div class="minor-bg-box">

        </div>
        <div class="form">
            <form action="{{ url('/login') }}" class="login" method="POST">
                <div class="welcome-msg-box">
                    <!----- <h4 class="welcome-msg">welcome to</h4><br>-->
                </div>
                <div class="logo-box">
                    <div class="logo">
                        <img src="{{asset('img/logo-cocobod.png')}}" id="coco-logo" height="100">
                    </div>
                    <div class="vl"></div>
                    <div class="text-box">
                        <h2 class="logo-heading">
                            <span class="logo-heading--main">Ghana Cocoa Board</span>
                            <span class="logo-heading--sub">Poised to Maintain Premium Quality Cocoa</span>

                        </h2>
                    </div>
                </div>
                <div class="message-box">
                    <h5 class="instruction-msg">Login to proceed to the homepage</h5><br>
                </div>
                <div class="input-field">
                    <input class="form_input" type="email" id="email" name="email" placeholder="Email" required><br>


                    @csrf
                    <input class="form_input" type="password" id="password" name="password" placeholder="Password"
                           required><br>

                    <input class="submit_input form_input" type="submit" name="login" id="btn-login" value="login">
                    @if ($errors->has('email'))
                        <span class="" style="font-size: 12px;color:red">
                                        <strong>{{ $errors->first('email') }}</strong>
                        </span>
                    @endif
                    @if ($errors->has('password'))
                        <span class="" style="font-size: 12px;color:red">
                                       <strong>{{ $errors->first('password') }}</strong>
                                    </span>
                    @endif
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Optional JavaScript -->
</body>

</html>
