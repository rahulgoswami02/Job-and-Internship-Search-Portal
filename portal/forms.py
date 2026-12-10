from django import forms
from django.contrib.auth.models import User
from django.contrib.auth.forms import UserCreationForm
from .models import Profile,Job,Application,CompanyReview
class RegisterForm(UserCreationForm):
    email=forms.EmailField(required=True)
    role=forms.ChoiceField(choices=Profile.ROLE_CHOICES)
    class Meta:
        model=User
        fields=["username","email","role","password1","password2"]

    def clean_email(self):
        email=self.cleaned_data["email"].strip()
        if User.objects.filter(email__iexact=email).exists():
            raise forms.ValidationError("An account with this email address already exists.")
        return email

    def save(self,commit=True):
        user=super().save(commit=False)
        user.email=self.cleaned_data["email"]
        if commit:
            user.save()
            user.profile.role=self.cleaned_data["role"]
            user.profile.full_name=user.username
            user.profile.save()
        return user
class ProfileForm(forms.ModelForm):
    class Meta:
        model=Profile
        exclude=["user","role"]
        widgets={"skills":forms.Textarea(attrs={"rows":3})}
class ResumeForm(forms.ModelForm):
    email=forms.EmailField(required=False)
    def __init__(self,*args,user=None,**kwargs):
        super().__init__(*args,**kwargs)
        self.user=user
        if user: self.fields["email"].initial=user.email
        self.fields["summary"].widget=forms.Textarea(attrs={"rows":4,"placeholder":"A short introduction about your experience and career goals"})
        self.fields["skills"].widget=forms.Textarea(attrs={"rows":3,"placeholder":"Python, Django, SQL, communication"})
        self.fields["experience"].widget=forms.Textarea(attrs={"rows":5,"placeholder":"Role, organization, dates, and your key achievements"})
        self.fields["projects"].widget=forms.Textarea(attrs={"rows":4,"placeholder":"Project name, tools used, and what you built"})
    def save(self,commit=True):
        profile=super().save(commit=commit)
        if commit and self.user:
            self.user.email=self.cleaned_data["email"]
            self.user.save(update_fields=["email"])
        return profile
    class Meta:
        model=Profile
        fields=["full_name","headline","email","phone","location","summary","education","experience","projects","skills","resume"]
        labels={"full_name":"Full name","headline":"Professional headline","phone":"Phone","location":"City and location","summary":"Professional summary","education":"Education","experience":"Work experience","projects":"Projects","skills":"Skills","resume":"Upload an existing resume (optional)"}
        widgets={"full_name":forms.TextInput(attrs={"placeholder":"Your name"}),"headline":forms.TextInput(attrs={"placeholder":"e.g. Junior Web Developer"}),"education":forms.TextInput(attrs={"placeholder":"Degree, institution, graduation year"})}
class JobForm(forms.ModelForm):
    class Meta:
        model=Job
        fields=["title","job_type","description","requirements","skills_required","location","salary","last_date","is_active"]
        widgets={"description":forms.Textarea(attrs={"rows":4}),"requirements":forms.Textarea(attrs={"rows":3}),"last_date":forms.DateInput(attrs={"type":"date"})}
class ApplicationForm(forms.ModelForm):
    class Meta:
        model=Application
        fields=["cover_letter"]
        widgets={"cover_letter":forms.Textarea(attrs={"rows":5})}
class CompanyReviewForm(forms.ModelForm):
    company=forms.ModelChoiceField(queryset=User.objects.none(),label="Company")
    def __init__(self,*args,user=None,**kwargs):
        super().__init__(*args,**kwargs)
        self.fields["company"].queryset=User.objects.filter(profile__role="company").order_by("username")
        self.user=user
    def clean_company(self):
        company=self.cleaned_data["company"]
        if self.user and CompanyReview.objects.filter(company=company,reviewer=self.user).exists():
            raise forms.ValidationError("You have already reviewed this company.")
        return company
    class Meta:
        model=CompanyReview
        fields=["company","rating","title","body"]
        widgets={"body":forms.Textarea(attrs={"rows":4,"maxlength":2000})}
class MessageForm(forms.Form):
    body=forms.CharField(max_length=4000,label="Message",widget=forms.Textarea(attrs={"rows":3,"placeholder":"Write a message to the employer..."}))
