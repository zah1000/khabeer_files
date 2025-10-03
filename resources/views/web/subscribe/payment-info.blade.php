<x-web.layout pageTitle="معلومات الدفع">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
    </head>
    <section class="blog-style-one" id="blog">
        <div class="container">
            <div class="sec-title text-center">
                <h3>بيانات الدفع</h3>
            </div>

            <form role="form" action="/pay" method= "POST">
                @csrf
                <div class="row my-5">
                    <h4>معلومات الطلب</h4>
                    <table class="bordered mb-4">
                        <tr>
                            <th>اسم الدورة</th>
                            <td>{{ $cart->course->title }}</td>
                        </tr>
                        <tr>
                            <th>قيمة الاشتراك</th>
                            <td>{{ $cart->price }} ريال سعودي</td>
                        </tr>

                        </tr>
                    </table>
                    <hr style= "mt-5 width: 50%; margin: auto; ">
                </div>


                <div class="row">
                    <h4>بيانات الدفع</h4>
                    <hr style= "mt-5 width: 50%; margin: auto; ">
                    <div class="paymentFeilds">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="col-md-8 form-group">
                            <label for = "first_name">الاسم الأول<span style="color:red;">
                                    *</span></label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-8 form-group">
                            <label for = "middle_name">الاسم الأوسط</label>
                            <input type="text" class="form-control" name="middle_name">
                        </div>
                        <div class="col-md-8 form-group">
                            <label for = "last_name">اسم العائلة<span style="color:red;">
                                    *</span></label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                        <div class="col-md-8 form-group">
                            <label for = "moble_number">رقم الجوال<span style="color:red;">
                                    *</span></label>
                            <input type="tel" id="phone" class="tel-input" required="required"
                                name="moble_number" pattern="^[0-9]+$">
                            <input type="hidden" name = "country_code" id = "countryCodeInput" value="">
                        </div>




                        <div class="col-md-8 form-group mt-5">
                            <button type="submit" class="btn btn-primary">ادفع الآن</button>
                        </div>

                    </div>

                </div>

            </form>
        </div><!-- /.container -->
    </section><!-- /.app-features -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
        integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        const phoneInputField = document.querySelector("#phone");
        const phoneInput = window.intlTelInput(phoneInputField, {
            initialCountry: "SA",
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
        });
        const countryList = $(".iti__selected-flag")
        $("form").submit(function() {
            let x = $("[aria-selected='true']");
            console.log(x[0].attributes["data-dial-code"].value)
            $('#countryCodeInput')[0].value = x[0].attributes["data-dial-code"].value
        });
    </script>

</x-web.layout>
