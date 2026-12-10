def account_badges(request):
    if not request.user.is_authenticated:
        return {}
    return {
        "unread_notification_count": request.user.application_notifications.filter(is_read=False).count(),
        "unread_message_count": _unread_messages(request),
    }


def _unread_messages(request):
    from .models import Message
    from django.db.models import Q

    conversations = Q(conversation__student=request.user) | Q(conversation__company=request.user)
    return Message.objects.filter(conversations, read_at__isnull=True).exclude(sender=request.user).count()
