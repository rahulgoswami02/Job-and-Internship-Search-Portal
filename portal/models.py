from django.db import models
from django.contrib.auth.models import User
from django.utils import timezone
class Profile(models.Model):
    ROLE_CHOICES=[("student","Student"),("company","Company")]
    user=models.OneToOneField(User,on_delete=models.CASCADE,related_name="profile")
    role=models.CharField(max_length=12,choices=ROLE_CHOICES,default="student")
    full_name=models.CharField(max_length=120,blank=True)
    headline=models.CharField(max_length=160,blank=True)
    phone=models.CharField(max_length=20,blank=True)
    location=models.CharField(max_length=120,blank=True)
    summary=models.TextField(blank=True)
    skills=models.TextField(blank=True)
    education=models.CharField(max_length=180,blank=True)
    experience=models.TextField(blank=True)
    projects=models.TextField(blank=True)
    company_name=models.CharField(max_length=160,blank=True)
    website=models.URLField(blank=True)
    resume=models.FileField(upload_to="resumes/",blank=True,null=True)
    def __str__(self): return f"{self.user.username} ({self.role})"
class Job(models.Model):
    TYPE_CHOICES=[("Job","Job"),("Internship","Internship")]
    company=models.ForeignKey(User,on_delete=models.CASCADE,related_name="job_posts")
    title=models.CharField(max_length=160)
    job_type=models.CharField(max_length=12,choices=TYPE_CHOICES,default="Job")
    description=models.TextField()
    requirements=models.TextField(blank=True)
    skills_required=models.CharField(max_length=250,blank=True)
    location=models.CharField(max_length=120)
    salary=models.CharField(max_length=80,blank=True)
    last_date=models.DateField(null=True,blank=True)
    created_at=models.DateTimeField(auto_now_add=True)
    is_active=models.BooleanField(default=True)
    is_demo=models.BooleanField(default=False)
    class Meta:
        ordering=["-created_at","-pk"]
        indexes=[
            models.Index(fields=["is_active","job_type"],name="job_active_type_idx"),
            models.Index(fields=["is_active","is_demo"],name="job_active_demo_idx"),
        ]
    def __str__(self): return self.title
    @property
    def days_until_close(self):
        if not self.last_date:
            return None
        return max((self.last_date-timezone.localdate()).days,0)
class Application(models.Model):
    STATUS_CHOICES=[("Pending","Pending"),("Shortlisted","Shortlisted"),("Accepted","Accepted"),("Rejected","Rejected")]
    job=models.ForeignKey(Job,on_delete=models.CASCADE,related_name="applications")
    student=models.ForeignKey(User,on_delete=models.CASCADE,related_name="applications")
    cover_letter=models.TextField(blank=True)
    status=models.CharField(max_length=12,choices=STATUS_CHOICES,default="Pending")
    applied_at=models.DateTimeField(auto_now_add=True)
    class Meta:
        unique_together=("job","student")
        ordering=["-applied_at"]
    def __str__(self): return f"{self.student.username} - {self.job.title}"

class SavedJob(models.Model):
    user=models.ForeignKey(User,on_delete=models.CASCADE,related_name="saved_jobs")
    job=models.ForeignKey(Job,on_delete=models.CASCADE,related_name="saved_by")
    saved_at=models.DateTimeField(auto_now_add=True)
    class Meta:
        ordering=["-saved_at"]
        constraints=[models.UniqueConstraint(fields=["user","job"],name="unique_saved_job_per_user")]

class HiddenJob(models.Model):
    user=models.ForeignKey(User,on_delete=models.CASCADE,related_name="hidden_jobs")
    job=models.ForeignKey(Job,on_delete=models.CASCADE,related_name="hidden_by")
    hidden_at=models.DateTimeField(auto_now_add=True)
    class Meta:
        ordering=["-hidden_at"]
        constraints=[models.UniqueConstraint(fields=["user","job"],name="unique_hidden_job_per_user")]

class CompanyReview(models.Model):
    company=models.ForeignKey(User,on_delete=models.CASCADE,related_name="company_reviews")
    reviewer=models.ForeignKey(User,on_delete=models.CASCADE,related_name="written_company_reviews")
    rating=models.PositiveSmallIntegerField(choices=[(1,"1 - Poor"),(2,"2 - Fair"),(3,"3 - Good"),(4,"4 - Very good"),(5,"5 - Excellent")])
    title=models.CharField(max_length=120)
    body=models.TextField(max_length=2000)
    created_at=models.DateTimeField(auto_now_add=True)
    class Meta:
        ordering=["-created_at"]
        constraints=[models.UniqueConstraint(fields=["company","reviewer"],name="one_company_review_per_user")]

class Conversation(models.Model):
    student=models.ForeignKey(User,on_delete=models.CASCADE,related_name="student_conversations")
    company=models.ForeignKey(User,on_delete=models.CASCADE,related_name="company_conversations")
    job=models.ForeignKey(Job,on_delete=models.CASCADE,related_name="conversations")
    created_at=models.DateTimeField(auto_now_add=True)
    class Meta:
        ordering=["-created_at"]
        constraints=[models.UniqueConstraint(fields=["student","company","job"],name="unique_job_conversation")]

class Message(models.Model):
    conversation=models.ForeignKey(Conversation,on_delete=models.CASCADE,related_name="messages")
    sender=models.ForeignKey(User,on_delete=models.CASCADE,related_name="sent_job_messages")
    body=models.TextField(max_length=4000)
    sent_at=models.DateTimeField(auto_now_add=True)
    read_at=models.DateTimeField(null=True,blank=True)
    class Meta:
        ordering=["sent_at"]

class ApplicationNotification(models.Model):
    recipient=models.ForeignKey(User,on_delete=models.CASCADE,related_name="application_notifications")
    application=models.ForeignKey(Application,on_delete=models.CASCADE,related_name="notifications")
    text=models.CharField(max_length=240)
    created_at=models.DateTimeField(auto_now_add=True)
    is_read=models.BooleanField(default=False)
    class Meta:
        ordering=["-created_at"]
