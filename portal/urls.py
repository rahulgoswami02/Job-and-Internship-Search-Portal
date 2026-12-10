from django.contrib.auth import views as auth_views
from django.urls import path
from . import views

urlpatterns = [
    path("", views.home, name="home"),
    path("register/", views.register, name="register"),
    path("login/", views.PortalLoginView.as_view(), name="login"),
    path("logout/", auth_views.LogoutView.as_view(), name="logout"),
    path("jobs/", views.job_list, name="job_list"),
    path("jobs/<int:pk>/", views.job_detail, name="job_detail"),
    path("jobs/<int:pk>/save/", views.toggle_saved_job, name="toggle_saved_job"),
    path("jobs/<int:pk>/hide/", views.toggle_hidden_job, name="toggle_hidden_job"),
    path("jobs/<int:pk>/apply/", views.apply_job, name="apply_job"),
    path("jobs/<int:pk>/message/", views.message_employer, name="message_employer"),
    path("saved-jobs/", views.saved_jobs, name="saved_jobs"),
    path("hidden-jobs/", views.hidden_jobs, name="hidden_jobs"),
    path("messages/", views.inbox, name="inbox"),
    path("messages/<int:pk>/", views.conversation, name="conversation"),
    path("notifications/", views.notifications, name="notifications"),
    path("company-reviews/", views.company_reviews, name="company_reviews"),
    path("company/<int:pk>/", views.company_detail, name="company_detail"),
    path("salary-guide/", views.salary_guide, name="salary_guide"),
    path("account/<slug:slug>/", views.account_page, name="account_page"),
    path("dashboard/", views.dashboard, name="dashboard"),
    path("profile/edit/", views.profile_edit, name="profile_edit"),
    path("resume/", views.resume_builder, name="resume_builder"),
    path("company/jobs/create/", views.job_create, name="job_create"),
    path("company/jobs/<int:pk>/edit/", views.job_edit, name="job_edit"),
    path("company/jobs/<int:pk>/delete/", views.job_delete, name="job_delete"),
    path("company/applications/<int:pk>/<str:status>/", views.update_application, name="update_application"),
]
