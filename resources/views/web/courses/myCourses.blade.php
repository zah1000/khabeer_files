@auth
    <x-web.layout pageTitle="">
        <section class="app-features">
            <div class="container">



                <h3 class="my-5">دوراتي</h3>
                <div class='row'>
@foreach ($subscribe as $subscribed)
    @if ($subscribed->course)
        <div class="col-md-4">
            <div class="card card--white">
                <div class="item">
                    <div class="single-blog-post">
                        <div class="card__img">
                            <span class="course-type-1">{{ $subscribed->course->price }} ريال</span>
                            <div class="lazyloaded">
                                @if ($subscribed->course->image_url)
                                    <img src="{{ Str::contains($subscribed->course->image_url, 'https') ? $subscribed->course->image_url : URL::to('storage/' . $subscribed->course->image_url) }}"
                                        alt="{{ $subscribed->course->title }}" />
                                @else
                                    <img src="/assets/web/img/placeholder.jpg" alt="صورة غير متوفرة" />
                                @endif
                            </div><!-- /.img-box -->
                        </div>
                        <div class="text-box">
                            <div class="card__info">
                                <div class="card__top">
                                    <span>{{ $subscribed->course->category->name }}</span>
                                    <h3>{{ $subscribed->course->title }}</h3>
                                </div>
                            </div>
                            <div class="card__bottom">
                                <div class="card__details ">
                                    <span><i class="fa fa-clock"></i> {{ $subscribed->course->period }} ساعة</span>
                                    <span><i class="fa fa-graduation-cap"></i> 9898 مشترك</span>
                                    <span class="card__publisher">
                                        <i class="fa fa-suitcase "></i>
                                        <a href="/course-category/{{ $subscribed->course->category->slug }}">
                                            {{ $subscribed->course->category->name }} 
                                        </a>
                                    </span>
                                </div>
                                <div class="card__publisher__border"></div>
                            </div>
                            <div class="card__outcomes">
                                <a href="/course/{{ $subscribed->course->slug }}">
                                    <h5>محتويات الدورة</h5>
                                    {{ $subscribed->course->short_description }}
                                </a>
                            </div>
                            <div style="padding-bottom: 0px;"></div>
                            <div class="card__nav">
                                <a class="card__more card__more--mobile"
                                    href="/course/{{ $subscribed->course->slug }}">دراسة الدورة</a>
                            </div>
                            <div style="padding-bottom: 180px;"></div>
                        </div><!-- /.text-box -->
                    </div><!-- /.single-blog-post -->
                </div><!-- /.col-md-4 -->
            </div>
        </div>
    @else
        <div class="col-md-4">
            <div class="alert alert-warning">الدورة غير متوفرة</div>
        </div>
    @endif
@endforeach

                </div>
            </div>
        </section>

    </x-web.layout>
@endauth
