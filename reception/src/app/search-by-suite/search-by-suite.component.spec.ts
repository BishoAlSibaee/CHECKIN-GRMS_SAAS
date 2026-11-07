import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SearchBySuiteComponent } from './search-by-suite.component';

describe('SearchBySuiteComponent', () => {
  let component: SearchBySuiteComponent;
  let fixture: ComponentFixture<SearchBySuiteComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SearchBySuiteComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SearchBySuiteComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
