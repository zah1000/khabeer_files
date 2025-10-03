<x-web.layout pageTitle="معلومات الدفع">
    <section class="blog-style-one" id="blog">
        <div class="container">
            <div class="sec-title text-center">
                <h3>تمت عملية الدفع بنجاح</h3>
            </div>
            <div class="row">
                <p>تم استقبال مدفوعاتك بنجاح</p>
                <p>رقم العملية :  {{$paymentData['id']}}</p>
                <p> <a href="/my-courses" class="btn btn-primary">مطالعة دوراتي </a></p>
            </div>

           
        </div><!-- /.container -->
    </section><!-- /.app-features -->
</x-web.layout>
