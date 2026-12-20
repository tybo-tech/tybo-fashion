import { Injectable } from '@angular/core';
import { HttpErrorResponse, HttpEvent, HttpHandler, HttpInterceptor, HttpRequest } from '@angular/common/http';
import { Observable, throwError } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { Constants } from 'src/constants/Constants';
import { environment } from 'src/environments/environment';

/**
 * Attaches the server-side session token to API calls and clears stale
 * credentials on 401. The API also sets an HttpOnly cookie, but the Bearer
 * token keeps cross-origin development working.
 */
@Injectable()
export class AuthInterceptor implements HttpInterceptor {
  intercept(
    request: HttpRequest<any>,
    next: HttpHandler
  ): Observable<HttpEvent<any>> {
    const token = localStorage.getItem(Constants.LocalAuthToken);
    const isApi = request.url.startsWith(environment.api);

    const authRequest =
      isApi && token
        ? request.clone({
            withCredentials: true,
            setHeaders: { Authorization: 'Bearer ' + token },
          })
        : isApi
        ? request.clone({ withCredentials: true })
        : request;

    return next.handle(authRequest).pipe(
      catchError((error: HttpErrorResponse) => {
        if (error.status === 401) {
          localStorage.removeItem(Constants.LocalAuthToken);
          localStorage.removeItem(Constants.LocalUser);
        }
        return throwError(() => error);
      })
    );
  }
}