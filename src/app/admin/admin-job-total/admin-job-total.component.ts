import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';
import { Job } from 'src/models/job.model';

@Component({
    selector: 'app-admin-job-total',
    templateUrl: './admin-job-total.component.html',
    styleUrls: ['./admin-job-total.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class AdminJobTotalComponent {
  @Input() job?: Job;
  @Output() showShipping = new EventEmitter<any>();
  @Output() showPayments = new EventEmitter<any>();
}
