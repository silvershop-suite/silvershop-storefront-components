<%-- The courses in this order (silvershop-suite/courses): when and where, and a link to add it to a calendar.
     Scope: the page, with $Order. --%>
<% with $Order %>
    <section class="silvershop-order-block silvershop-order-courses" aria-labelledby="silvershop-order-courses-title">
        <h2 class="silvershop-order-page__title" id="silvershop-order-courses-title"><%t SilverShop\Storefront.OrderCoursesTitle "Courses" %></h2>
        <ul class="silvershop-order-courses__list" role="list">
            <% loop $Items %><% if $IsCourseLine %>
                <li class="silvershop-order-course">
                    <p class="silvershop-order-course__title">$SessionTitle</p>
                    <% if $SessionStartsAt %><p><time datetime="$SessionStartsAt.Rfc3339">$SessionStartsAt.Nice</time><% if $SessionVenue %>, $SessionVenue<% end_if %></p><% end_if %>
                    <% if $AddToCalendarLink %><p><a class="silvershop-ui-link" href="$AddToCalendarLink"><%t SilverShop\Storefront.OrderAddToCalendar "Add to calendar" %><span class="silvershop-ui-hidden-text">: $SessionTitle</span></a></p><% end_if %>
                </li>
            <% end_if %><% end_loop %>
        </ul>
    </section>
<% end_with %>
