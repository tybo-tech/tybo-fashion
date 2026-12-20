import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { User } from 'src/models/user.model';

@Component({
    selector: 'app-view-user-contact',
    templateUrl: './view-user-contact.component.html',
    styleUrls: ['./view-user-contact.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ViewUserContactComponent {
  @Input() user?: User;
  @Input() show_shipping = false;
}
