$(function() {
    $(window).on('scroll', function() {
        if ($(window).scrollTop() > 10) {
            $('.navbar').addClass('active');
            $('#front').removeClass('text-light');
            $('#front').addClass('text-theme');
        } else {
            $('.navbar').removeClass('active');
            $('#front').addClass('text-light');
            $('#front').removeClass('text-theme');
        }
    });
});

$(window).scroll(function() {
    var scrolledY = -2 * $(window).scrollTop();
    $('.parallax-digital').css('background-position', 'left ' + (scrolledY) + 'px');
});
